<?php

namespace Database\Seeders;

use App\Jobs\DocumentProcessingJob;
use App\Models\AuditReport;
use App\Models\Department;
use App\Models\Document;
use App\Models\Role;
use App\Models\User;
use App\Models\Website;
use App\Models\WebsiteIssue;
use App\Models\WebsiteMetric;
use App\Models\WebsiteScan;
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Models\AiSource;
use App\Models\Conversation;
use App\Models\Message;

class DemoSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $adminRole = Role::query()->firstOrCreate([
            'name' => 'admin',
        ]);

        $department = Department::query()->firstOrCreate([
            'name' => 'Bilgi İşlem',
        ]);

        $user = User::query()->firstOrCreate(
            [
                'email' => 'mert@example.com',
            ],
            [
                'name' => 'Mert Öztürk',
                'password' => Hash::make(
                    'AuraDay17!2026'
                ),
                'role_id' => $adminRole->id,
                'department_id' => $department->id,
            ]
        );

        $user->update([
            'name' => 'Mert Öztürk',
            'role_id' => $adminRole->id,
            'department_id' => $department->id,
        ]);

        $documentContent = implode(PHP_EOL, [
            'Web Sitesi İletişim Standartları',
            '',
            'Her kurumsal web sitesinde erişilebilir ',
            'bir iletişim sayfası bulunmalıdır.',
            '',
            'İletişim sayfasında kurumun açık adresi ',
            'eksiksiz ve görünür biçimde yer almalıdır.',
            '',
            'Kullanıcıların kuruma ulaşabilmesi için ',
            'e-posta adresi ve telefon numarası ',
            'gösterilmelidir.',
        ]);

        $documentPath = (
        'documents/demo/web-standards.txt'
        );

        Storage::disk('local')->put(
            $documentPath,
            $documentContent
        );

        $document = Document::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'file_path' => $documentPath,
            ],
            [
                'title' => (
                'Web Standartları - İletişim Kuralları'
                ),
                'category' => (
                Document::CATEGORY_WEB_STANDARDS
                ),
                'file_name' => 'web-standards.txt',
                'file_type' => 'text/plain',
                'file_size' => strlen($documentContent),
            ]
        );

        $website = Website::query()->updateOrCreate(
            [
                'department_id' => $department->id,
                'base_url' => 'https://www.python.org',
            ],
            [
                'user_id' => $user->id,
                'name' => 'Python Resmî Sitesi',
                'max_pages' => 3,
                'request_delay_ms' => 300,
                'timeout_seconds' => 10,
                'is_active' => true,
            ]
        );

        $scanDefinitions = [
            [
                'key' => 'first',
                'completed_at' => '2026-09-01 10:00:00',
                'pages' => 3,
                'scores' => [
                    'overall' => 58,
                    'seo' => 55,
                    'security' => 50,
                    'performance' => 62,
                    'accessibility' => 70,
                ],
                'assessment' => (
                    'Web sitesinde önemli iyileştirme '
                    .'alanları bulunmaktadır.'
                ),
                'response_time' => 3200,
            ],
            [
                'key' => 'second',
                'completed_at' => '2026-09-03 10:00:00',
                'pages' => 3,
                'scores' => [
                    'overall' => 72,
                    'seo' => 70,
                    'security' => 65,
                    'performance' => 75,
                    'accessibility' => 82,
                ],
                'assessment' => (
                    'Önceki denetime göre belirgin '
                    .'bir gelişme sağlanmıştır.'
                ),
                'response_time' => 2450,
            ],
            [
                'key' => 'latest',
                'completed_at' => '2026-09-05 10:00:00',
                'pages' => 3,
                'scores' => [
                    'overall' => 84,
                    'seo' => 85,
                    'security' => 78,
                    'performance' => 86,
                    'accessibility' => 90,
                ],
                'assessment' => (
                    'Genel kalite yükselmiştir. Güvenlik '
                    .'ve iletişim bilgileri geliştirilmelidir.'
                ),
                'response_time' => 1800,
            ],
        ];

        $scans = [];

        foreach ($scanDefinitions as $definition) {
            $completedAt = CarbonImmutable::parse(
                $definition['completed_at'],
                'UTC'
            );

            $scores = $definition['scores'];

            $scan = WebsiteScan::query()->updateOrCreate(
                [
                    'website_id' => $website->id,
                    'completed_at' => $completedAt,
                ],
                [
                    'user_id' => $user->id,
                    'status' => (
                    WebsiteScan::STATUS_COMPLETED
                    ),
                    'max_pages' => 3,
                    'request_delay_ms' => 300,
                    'timeout_seconds' => 10,
                    'pages_discovered' => (
                    $definition['pages']
                    ),
                    'crawl_result' => [
                        'page_count' => (
                        $definition['pages']
                        ),
                        'base_url' => $website->base_url,
                    ],
                    'analysis_result' => [
                        'overall_score' => (
                        $scores['overall']
                        ),
                        'seo_score' => $scores['seo'],
                        'security_score' => (
                        $scores['security']
                        ),
                        'performance_score' => (
                        $scores['performance']
                        ),
                        'accessibility_score' => (
                        $scores['accessibility']
                        ),
                    ],
                    'error_message' => null,
                    'started_at' => (
                    $completedAt->subMinutes(2)
                    ),
                ]
            );

            AuditReport::query()->updateOrCreate(
                [
                    'website_scan_id' => $scan->id,
                ],
                [
                    'overall_score' => $scores['overall'],
                    'seo_score' => $scores['seo'],
                    'security_score' => (
                    $scores['security']
                    ),
                    'performance_score' => (
                    $scores['performance']
                    ),
                    'accessibility_score' => (
                    $scores['accessibility']
                    ),
                    'weights' => [
                        'seo' => 0.25,
                        'security' => 0.30,
                        'performance' => 0.25,
                        'accessibility' => 0.20,
                    ],
                    'weighted_scores' => [
                        'seo' => round(
                            $scores['seo'] * 0.25,
                            2
                        ),
                        'security' => round(
                            $scores['security'] * 0.30,
                            2
                        ),
                        'performance' => round(
                            $scores['performance'] * 0.25,
                            2
                        ),
                        'accessibility' => round(
                            $scores['accessibility'] * 0.20,
                            2
                        ),
                    ],
                    'general_assessment' => (
                    $definition['assessment']
                    ),
                    'priority_recommendations' => [
                        [
                            'issue_code' => 'missing_csp',
                            'recommendation' => (
                                'Content-Security-Policy '
                                .'başlığı eklenmelidir.'
                            ),
                        ],
                    ],
                ]
            );

            WebsiteMetric::query()->updateOrCreate(
                [
                    'website_scan_id' => $scan->id,
                    'metric_key' => 'response_time_ms',
                    'page_url' => $website->base_url,
                ],
                [
                    'category' => 'performance',
                    'metric_value' => [
                        'value' => (
                        $definition['response_time']
                        ),
                    ],
                    'unit' => 'ms',
                ]
            );

            $scans[$definition['key']] = $scan;
        }

        $latestScan = $scans['latest'];

        $issues = [
            [
                'category' => 'accessibility',
                'code' => 'missing_contact_address',
                'severity' => 'high',
                'message' => (
                    'İletişim sayfasında açık adres '
                    .'bulunamadı.'
                ),
                'recommendation' => (
                'İletişim sayfasına açık adres ekleyin.'
                ),
                'page_url' => (
                'https://www.python.org/about/help/'
                ),
            ],
            [
                'category' => 'security',
                'code' => 'missing_csp',
                'severity' => 'high',
                'message' => (
                    'Content-Security-Policy başlığı '
                    .'bulunamadı.'
                ),
                'recommendation' => (
                'Content-Security-Policy başlığı ekleyin.'
                ),
                'page_url' => $website->base_url,
            ],
            [
                'category' => 'seo',
                'code' => 'missing_meta_description',
                'severity' => 'medium',
                'message' => (
                'Bir sayfada meta açıklaması bulunamadı.'
                ),
                'recommendation' => (
                    'Sayfaya açıklayıcı bir meta '
                    .'description ekleyin.'
                ),
                'page_url' => (
                'https://www.python.org/about/'
                ),
            ],
        ];

        foreach ($issues as $issueData) {
            WebsiteIssue::query()->updateOrCreate(
                [
                    'website_scan_id' => $latestScan->id,
                    'code' => $issueData['code'],
                    'page_url' => $issueData['page_url'],
                ],
                [
                    'category' => $issueData['category'],
                    'severity' => $issueData['severity'],
                    'message' => $issueData['message'],
                    'recommendation' => (
                    $issueData['recommendation']
                    ),
                ]
            );
        }

        $conversation = Conversation::query()
            ->updateOrCreate(
                [
                    'user_id' => $user->id,
                    'title' => (
                    'Web Standartları Analizi'
                    ),
                ]
            );

        $conversationRows = [
            [
                'created_at' => '2026-09-01 12:00:00',
                'question' => (
                    'Kurumsal iletişim sayfasında hangi '
                    .'bilgiler bulunmalıdır?'
                ),
                'answer' => (
                    'Açık adres, e-posta adresi ve telefon '
                    .'numarası görünür olmalıdır.'
                ),
            ],
            [
                'created_at' => '2026-09-02 12:00:00',
                'question' => (
                    'İletişim sayfasında açık adres '
                    .'gösterilmesi gerekli midir?'
                ),
                'answer' => (
                    'Evet. Kurumun açık adresi eksiksiz '
                    .'ve erişilebilir biçimde sunulmalıdır.'
                ),
            ],
            [
                'created_at' => '2026-09-03 12:00:00',
                'question' => (
                    'Kullanıcılar kuruma hangi iletişim '
                    .'kanallarıyla ulaşabilmelidir?'
                ),
                'answer' => (
                    'Kullanıcılara e-posta ve telefon '
                    .'iletişim seçenekleri sağlanmalıdır.'
                ),
            ],
            [
                'created_at' => '2026-09-04 12:00:00',
                'question' => (
                    'Web sitesindeki iletişim bilgilerinin '
                    .'görünürlüğü nasıl olmalıdır?'
                ),
                'answer' => (
                    'İletişim bilgileri kolay bulunabilir '
                    .'ve okunabilir biçimde gösterilmelidir.'
                ),
            ],
            [
                'created_at' => '2026-09-05 12:00:00',
                'question' => (
                    'Python sitesinin açık adres kuralına '
                    .'uygunluğu nedir?'
                ),
                'answer' => (
                    'Denetim sonucuna göre açık adres '
                    .'bulunmadığından sonuç uyumsuzdur.'
                ),
            ],
        ];

        foreach (
            $conversationRows as $index => $row
        ) {
            $userMessage = Message::query()
                ->updateOrCreate(
                    [
                        'conversation_id' => (
                        $conversation->id
                        ),
                        'role' => Message::ROLE_USER,
                        'content' => $row['question'],
                    ]
                );

            $userMessage->forceFill([
                'created_at' => $row['created_at'],
                'updated_at' => $row['created_at'],
            ])->saveQuietly();

            $assistantCreatedAt = CarbonImmutable::parse(
                $row['created_at'],
                'UTC'
            )->addMinute();

            $assistantMessage = Message::query()
                ->updateOrCreate(
                    [
                        'conversation_id' => (
                        $conversation->id
                        ),
                        'role' => (
                        Message::ROLE_ASSISTANT
                        ),
                        'content' => $row['answer'],
                    ]
                );

            $assistantMessage->forceFill([
                'created_at' => $assistantCreatedAt,
                'updated_at' => $assistantCreatedAt,
            ])->saveQuietly();

            AiSource::query()->updateOrCreate(
                [
                    'message_id' => (
                    $assistantMessage->id
                    ),
                    'document_id' => $document->id,
                    'chunk_index' => 0,
                ],
                [
                    'document_title' => (
                    $document->title
                    ),
                    'page_number' => null,
                    'source' => $document->file_path,
                    'similarity_score' => (
                        0.82 + ($index * 0.02)
                    ),
                ]
            );
        }

        $activityRows = [
            [
                'event' => 'document.uploaded',
                'method' => 'POST',
                'path' => '/api/documents',
                'resource_type' => Document::class,
                'resource_id' => $document->id,
                'created_at' => '2026-09-05 09:15:00',
            ],
            [
                'event' => 'website.scan.completed',
                'method' => 'POST',
                'path' => (
                "/api/websites/{$website->id}/scan"
                ),
                'resource_type' => WebsiteScan::class,
                'resource_id' => $latestScan->id,
                'created_at' => '2026-09-05 10:00:00',
            ],
            [
                'event' => 'cross_analysis.completed',
                'method' => 'POST',
                'path' => (
                    "/api/websites/{$website->id}/"
                    .'cross-analysis'
                ),
                'resource_type' => Website::class,
                'resource_id' => $website->id,
                'created_at' => '2026-09-05 10:10:00',
            ],
        ];

        foreach ($activityRows as $row) {
            DB::table('activity_logs')->updateOrInsert(
                [
                    'user_id' => $user->id,
                    'event' => $row['event'],
                    'created_at' => $row['created_at'],
                ],
                [
                    'status' => 'success',
                    'method' => $row['method'],
                    'path' => $row['path'],
                    'resource_type' => (
                    $row['resource_type']
                    ),
                    'resource_id' => $row['resource_id'],
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'AURA Demo Seeder',
                    'response_status' => 200,
                    'context' => json_encode([
                        'demo' => true,
                    ], JSON_THROW_ON_ERROR),
                    'updated_at' => $row['created_at'],
                ]
            );
        }

        $usageRows = [
            ['2026-09-01 12:00:00', 720, 180],
            ['2026-09-02 12:00:00', 840, 210],
            ['2026-09-03 12:00:00', 910, 230],
            ['2026-09-04 12:00:00', 1050, 280],
            ['2026-09-05 12:00:00', 1180, 320],
        ];

        foreach ($usageRows as $usageRow) {
            DB::table('ai_usage_logs')->updateOrInsert(
                [
                    'user_id' => $user->id,
                    'feature' => 'rag_answer',
                    'created_at' => $usageRow[0],
                ],
                [
                    'model' => 'llama-3.3-70b-versatile',
                    'input_tokens' => $usageRow[1],
                    'output_tokens' => $usageRow[2],
                    'estimated_cost' => '0.00150000',
                    'context' => json_encode([
                        'demo' => true,
                    ], JSON_THROW_ON_ERROR),
                    'updated_at' => $usageRow[0],
                ]
            );
        }

        if (
            ! app()->environment('testing')
            && (
                $document->wasRecentlyCreated
                || $document->status
                === Document::STATUS_FAILED
            )
        ) {
            $document->update([
                'status' => Document::STATUS_UPLOADED,
                'processing_error' => null,
            ]);

            DocumentProcessingJob::dispatch(
                $document->fresh()
            );
        }
    }
}
