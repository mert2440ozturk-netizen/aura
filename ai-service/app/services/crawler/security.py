import ipaddress
import socket
from urllib.parse import (
    SplitResult,
    urlsplit,
    urlunsplit,
)


ALLOWED_SCHEMES = {
    "http",
    "https",
}


class UnsafeUrlError(ValueError):
    pass


def normalize_url(url: str) -> str:
    cleaned_url = url.strip()

    if not cleaned_url:
        raise UnsafeUrlError(
            "URL cannot be empty."
        )

    parsed = urlsplit(cleaned_url)
    scheme = parsed.scheme.lower()

    if scheme not in ALLOWED_SCHEMES:
        raise UnsafeUrlError(
            "Only HTTP and HTTPS URLs are allowed."
        )

    if parsed.username is not None or parsed.password is not None:
        raise UnsafeUrlError(
            "URLs containing credentials are not allowed."
        )

    hostname = parsed.hostname

    if hostname is None:
        raise UnsafeUrlError(
            "URL hostname is missing."
        )

    hostname = hostname.rstrip(".").lower()

    if not hostname:
        raise UnsafeUrlError(
            "URL hostname is missing."
        )

    if "%" in hostname:
        raise UnsafeUrlError(
            "Scoped IP addresses are not allowed."
        )

    try:
        port = parsed.port
    except ValueError as exception:
        raise UnsafeUrlError(
            "URL port is invalid."
        ) from exception

    default_port = (
        443
        if scheme == "https"
        else 80
    )

    host_for_netloc = (
        f"[{hostname}]"
        if ":" in hostname
        else hostname
    )

    netloc = host_for_netloc

    if port is not None and port != default_port:
        netloc = f"{host_for_netloc}:{port}"

    normalized = SplitResult(
        scheme=scheme,
        netloc=netloc,
        path=parsed.path or "/",
        query=parsed.query,
        fragment="",
    )

    return urlunsplit(normalized)


def validate_public_url(url: str) -> str:
    normalized_url = normalize_url(url)
    parsed = urlsplit(normalized_url)

    hostname = parsed.hostname

    if hostname is None:
        raise UnsafeUrlError(
            "URL hostname is missing."
        )

    if (
        hostname == "localhost"
        or hostname.endswith(".localhost")
    ):
        raise UnsafeUrlError(
            "Localhost URLs are not allowed."
        )

    port = parsed.port or (
        443
        if parsed.scheme == "https"
        else 80
    )

    try:
        address_info = socket.getaddrinfo(
            hostname,
            port,
            family=socket.AF_UNSPEC,
            type=socket.SOCK_STREAM,
            proto=socket.IPPROTO_TCP,
        )
    except socket.gaierror as exception:
        raise UnsafeUrlError(
            "URL hostname could not be resolved."
        ) from exception

    resolved_addresses = {
        item[4][0].split("%", maxsplit=1)[0]
        for item in address_info
    }

    if not resolved_addresses:
        raise UnsafeUrlError(
            "URL hostname did not resolve to an IP address."
        )

    for address in resolved_addresses:
        try:
            ip_address = ipaddress.ip_address(address)
        except ValueError as exception:
            raise UnsafeUrlError(
                "Resolved IP address is invalid."
            ) from exception

        if not ip_address.is_global:
            raise UnsafeUrlError(
                (
                    "URL resolves to a non-public "
                    f"IP address: {ip_address}."
                )
            )

    return normalized_url


def same_origin(
    first_url: str,
    second_url: str,
) -> bool:
    first = urlsplit(normalize_url(first_url))
    second = urlsplit(normalize_url(second_url))

    first_port = first.port or (
        443
        if first.scheme == "https"
        else 80
    )

    second_port = second.port or (
        443
        if second.scheme == "https"
        else 80
    )

    return (
        first.scheme == second.scheme
        and first.hostname == second.hostname
        and first_port == second_port
    )