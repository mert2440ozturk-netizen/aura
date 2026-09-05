import socket
import unittest
from unittest.mock import AsyncMock, patch

import httpx

from app.services.crawler.crawler import (
    RedirectLimitExceededError,
    WebsiteCrawler,
)
from app.services.crawler.security import (
    UnsafeUrlError,
    normalize_url,
    same_origin,
    validate_public_url,
)


def public_address_info(
    hostname: str,
    port: int,
    *args,
    **kwargs,
):
    return [
        (
            socket.AF_INET,
            socket.SOCK_STREAM,
            socket.IPPROTO_TCP,
            "",
            ("8.8.8.8", port),
        ),
    ]


class CrawlerSecurityTest(unittest.TestCase):
    def test_only_http_and_https_schemes_are_allowed(
        self,
    ) -> None:
        with self.assertRaises(UnsafeUrlError):
            normalize_url("ftp://example.com/file")

        with self.assertRaises(UnsafeUrlError):
            normalize_url("file:///etc/passwd")

    def test_urls_containing_credentials_are_rejected(
        self,
    ) -> None:
        with self.assertRaises(UnsafeUrlError):
            normalize_url(
                "https://admin:secret@example.com"
            )

    def test_localhost_is_rejected(
        self,
    ) -> None:
        with self.assertRaises(UnsafeUrlError):
            validate_public_url(
                "http://localhost/admin"
            )

        with self.assertRaises(UnsafeUrlError):
            validate_public_url(
                "http://api.localhost/internal"
            )

    @patch(
        "app.services.crawler.security.socket.getaddrinfo"
    )
    def test_private_ipv4_addresses_are_rejected(
        self,
        getaddrinfo,
    ) -> None:
        private_addresses = [
            "127.0.0.1",
            "10.0.0.1",
            "172.16.0.1",
            "192.168.1.1",
            "169.254.169.254",
        ]

        for address in private_addresses:
            getaddrinfo.return_value = [
                (
                    socket.AF_INET,
                    socket.SOCK_STREAM,
                    socket.IPPROTO_TCP,
                    "",
                    (address, 80),
                ),
            ]

            with self.subTest(address=address):
                with self.assertRaises(
                    UnsafeUrlError
                ):
                    validate_public_url(
                        f"http://{address}/"
                    )

    @patch(
        "app.services.crawler.security.socket.getaddrinfo"
    )
    def test_private_ipv6_addresses_are_rejected(
        self,
        getaddrinfo,
    ) -> None:
        private_addresses = [
            "::1",
            "fc00::1",
            "fe80::1",
        ]

        for address in private_addresses:
            getaddrinfo.return_value = [
                (
                    socket.AF_INET6,
                    socket.SOCK_STREAM,
                    socket.IPPROTO_TCP,
                    "",
                    (address, 443, 0, 0),
                ),
            ]

            with self.subTest(address=address):
                with self.assertRaises(
                    UnsafeUrlError
                ):
                    validate_public_url(
                        f"https://[{address}]/"
                    )

    @patch(
        "app.services.crawler.security.socket.getaddrinfo"
    )
    def test_mixed_public_and_private_dns_is_rejected(
        self,
        getaddrinfo,
    ) -> None:
        getaddrinfo.return_value = [
            (
                socket.AF_INET,
                socket.SOCK_STREAM,
                socket.IPPROTO_TCP,
                "",
                ("8.8.8.8", 443),
            ),
            (
                socket.AF_INET,
                socket.SOCK_STREAM,
                socket.IPPROTO_TCP,
                "",
                ("10.0.0.1", 443),
            ),
        ]

        with self.assertRaises(UnsafeUrlError):
            validate_public_url(
                "https://mixed.example.com"
            )

    @patch(
        "app.services.crawler.security.socket.getaddrinfo",
        side_effect=socket.gaierror,
    )
    def test_unresolvable_hostname_is_rejected(
        self,
        getaddrinfo,
    ) -> None:
        with self.assertRaises(UnsafeUrlError):
            validate_public_url(
                "https://unknown.invalid"
            )

    @patch(
        "app.services.crawler.security.socket.getaddrinfo",
        side_effect=public_address_info,
    )
    def test_public_url_is_normalized(
        self,
        getaddrinfo,
    ) -> None:
        result = validate_public_url(
            " HTTPS://Example.COM:443/path#fragment "
        )

        self.assertEqual(
            "https://example.com/path",
            result,
        )

    def test_same_origin_checks_scheme_host_and_port(
        self,
    ) -> None:
        self.assertTrue(
            same_origin(
                "https://example.com/a",
                "https://example.com/b",
            )
        )

        self.assertFalse(
            same_origin(
                "https://example.com",
                "http://example.com",
            )
        )

        self.assertFalse(
            same_origin(
                "https://example.com",
                "https://example.com:8443",
            )
        )


class CrawlerRedirectSecurityTest(
    unittest.IsolatedAsyncioTestCase
):
    async def test_redirect_to_private_ip_is_rejected(
        self,
    ) -> None:
        def address_info(
            hostname: str,
            port: int,
            *args,
            **kwargs,
        ):
            address = (
                "8.8.8.8"
                if hostname == "example.com"
                else "127.0.0.1"
            )

            return [
                (
                    socket.AF_INET,
                    socket.SOCK_STREAM,
                    socket.IPPROTO_TCP,
                    "",
                    (address, port),
                ),
            ]

        response = httpx.Response(
            302,
            headers={
                "location": (
                    "http://127.0.0.1/admin"
                ),
            },
            request=httpx.Request(
                "GET",
                "https://example.com/",
            ),
        )

        client = AsyncMock()
        client.get.return_value = response

        crawler = WebsiteCrawler(
            max_pages=1,
            request_delay_ms=0,
            timeout_seconds=5,
        )

        with patch(
            "app.services.crawler.security.socket.getaddrinfo",
            side_effect=address_info,
        ):
            with self.assertRaises(UnsafeUrlError):
                await crawler._fetch(
                    client,
                    "https://example.com/",
                )

        client.get.assert_awaited_once()

    async def test_redirect_limit_is_enforced(
        self,
    ) -> None:
        response = httpx.Response(
            302,
            headers={
                "location": "/next",
            },
            request=httpx.Request(
                "GET",
                "https://example.com/",
            ),
        )

        client = AsyncMock()
        client.get.return_value = response

        crawler = WebsiteCrawler(
            max_pages=1,
            request_delay_ms=0,
            timeout_seconds=5,
        )

        with patch(
            "app.services.crawler.security.socket.getaddrinfo",
            side_effect=public_address_info,
        ):
            with self.assertRaises(
                RedirectLimitExceededError
            ):
                await crawler._fetch(
                    client,
                    "https://example.com/",
                )


if __name__ == "__main__":
    unittest.main()