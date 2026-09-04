<?php

namespace App\Services;

use App\Models\Document;
use App\Models\User;
use App\Models\Website;
use App\Models\WebsiteScan;
use DomainException;
use Illuminate\Database\Eloquent\Builder;

class CrossIntelligenceService
{
    public function __construct(
        private readonly PythonRagService $ragService
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function analyze(
        User $user,
        Website $website,
        ?int $scanId,
        string $documentCategory
    ): array {
        $scan = $this->findAuditScan(
            $website,
            $scanId
        );

        $documents = $this->findDocuments(
            $user,
            $documentCategory
        );

        if ($documents->isEmpty()) {
            throw new DomainException(
                'Seçilen kategoride işlenmiş ve erişilebilir '
                .'bir doküman bulunamadı.'
            );
        }

        $auditData = $this->buildAuditData($scan);

        $ragResult = $this->ragService->answer(
            $this->buildQuestion($auditData),
            $documents
                ->pluck('id')
                ->map(
                    static fn ($id): int => (int) $id
                )
                ->all()
        );

        return [
            'website' => [
                'id' => $website->id,
                'name' => $website->name,
                'base_url' => $website->base_url,
            ],
            'scan' => [
                'id' => $scan->id,
                'status' => $scan->status,
                'completed_at' => (
                $scan->completed_at?->toISOString()
                ),
            ],
            'document_category' => $documentCategory,
            'documents' => $documents
                ->map(
                    static fn (Document $document): array => [
                        'id' => $document->id,
                        'title' => $document->title,
                        'category' => $document->category,
                    ]
                )
                ->values(),
            'audit' => $auditData,
            'cross_analysis' => [
                'status' => $ragResult['status'],
                'report' => $ragResult['answer'],
                'sources' => $ragResult['sources'],
            ],
        ];
    }

    private function findAuditScan(
        Website $website,
        ?int $scanId
    ): WebsiteScan {
        $query = $website->scans()
            ->where(
                'status',
                WebsiteScan::STATUS_COMPLETED
            )
            ->whereHas('auditReport')
            ->with([
                'auditReport',
                'issues',
                'metrics',
            ]);

        if ($scanId !== null) {
            $query->whereKey($scanId);
        } else {
            $query
                ->orderByDesc('completed_at')
                ->orderByDesc('id');
        }

        $scan = $query->first();

        if ($scan === null) {
            throw new DomainException(
                $scanId === null
                    ? 'Web sitesi için tamamlanmış bir '
                    .'denetim raporu bulunamadı.'
                    : 'Belirtilen tarama bu web sitesine ait '
                    .'tamamlanmış bir denetim değildir.'
            );
        }

        return $scan;
    }

    private function findDocuments(
        User $user,
        string $documentCategory
    ) {
        $query = Document::query()
            ->where('category', $documentCategory)
            ->where(
                'status',
                Document::STATUS_PROCESSED
            )
            ->orderBy('id');

        $this->applyDocumentVisibility(
            $query,
            $user
        );

        return $query->get([
            'id',
            'user_id',
            'title',
            'category',
        ]);
    }

    private function applyDocumentVisibility(
        Builder $query,
        User $user
    ): void {
        if ($user->role?->name === 'admin') {
            return;
        }

        if (
            $user->role?->name === 'kurum_yoneticisi'
            && $user->department_id !== null
        ) {
            $query->whereHas(
                'user',
                static function (Builder $userQuery) use (
                    $user
                ): void {
                    $userQuery->where(
                        'department_id',
                        $user->department_id
                    );
                }
            );

            return;
        }

        $query->where('user_id', $user->id);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAuditData(
        WebsiteScan $scan
    ): array {
        $report = $scan->auditReport;

        return [
            'scores' => [
                'overall' => $report->overall_score,
                'seo' => $report->seo_score,
                'security' => $report->security_score,
                'performance' => (
                $report->performance_score
                ),
                'accessibility' => (
                $report->accessibility_score
                ),
            ],
            'issues' => $scan->issues
                ->map(
                    static fn ($issue): array => [
                        'category' => $issue->category,
                        'code' => $issue->code,
                        'severity' => $issue->severity,
                        'message' => $issue->message,
                        'recommendation' => (
                        $issue->recommendation
                        ),
                        'page_url' => $issue->page_url,
                    ]
                )
                ->values()
                ->all(),
            'metrics' => $scan->metrics
                ->map(
                    static fn ($metric): array => [
                        'category' => $metric->category,
                        'key' => $metric->metric_key,
                        'value' => $metric->metric_value,
                        'unit' => $metric->unit,
                        'page_url' => $metric->page_url,
                    ]
                )
                ->values()
                ->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $auditData
     */
    private function buildQuestion(
        array $auditData
    ): string {
        $auditJson = json_encode(
            $auditData,
            JSON_THROW_ON_ERROR
            | JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
        );

        return <<<PROMPT
Doküman bağlamında açıkça belirtilen web sitesi
kurallarını çıkar ve aşağıdaki teknik denetim verileriyle
karşılaştır.

Yalnızca dokümanda açıkça bulunan kuralları kullan.
Dokümanda bulunmayan bir kural üretme. Her kuralı
denetim verisindeki sorunlar, ölçümler ve puanlarla
karşılaştır.

Her kural için aşağıdaki alanları yaz:
- Kural
- Durum: UYUMLU, UYUMSUZ veya BELİRLENEMEDİ
- Doküman kanıtı
- Denetim kanıtı
- Öneri

Bir kuralın karşılanmadığı denetim verilerinde açıkça
görülüyorsa UYUMSUZ olarak belirt. Karşılandığı açıkça
görülüyorsa UYUMLU olarak belirt. Yeterli teknik kanıt
bulunmuyorsa BELİRLENEMEDİ sonucunu kullan.

Raporu Türkçe, açık ve kısa biçimde hazırla.

Teknik denetim verileri:
{$auditJson}
PROMPT;
    }
}
