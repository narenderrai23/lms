<?php

namespace Modules\MailManager\Models;

use App\Models\Traits\HasTableColumns;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\MailManager\database\factories\EmailTemplateFactory;

class EmailTemplate extends Model
{
    use HasFactory, HasTableColumns, SoftDeletes;

    protected $fillable = [
        'name',
        'key',
        'subject',
        'body',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
        ];
    }

    /**
     * Status as an HTML badge (for datatables / show pages).
     */
    public function getStatusLabelAttribute(): string
    {
        return (int) $this->status === 1
            ? '<span class="badge bg-success">Active</span>'
            : '<span class="badge bg-secondary">Inactive</span>';
    }

    /**
     * Render this template's subject and body, substituting {{ token }}
     * placeholders with the given data. Plain token replacement (not Blade) so
     * admin-authored templates can never execute arbitrary PHP.
     *
     * @param  array<string, scalar|null>  $data
     * @return array{subject: string, body: string}
     */
    public function render(array $data = []): array
    {
        return [
            'subject' => $this->replaceTokens((string) $this->subject, $data),
            'body' => $this->replaceTokens((string) $this->body, $data),
        ];
    }

    /**
     * Replace `{{ key }}` / `{{key}}` tokens with their values.
     *
     * @param  array<string, scalar|null>  $data
     */
    protected function replaceTokens(string $text, array $data): string
    {
        foreach ($data as $key => $value) {
            $text = preg_replace(
                '/\{\{\s*'.preg_quote($key, '/').'\s*\}\}/',
                (string) $value,
                $text
            );
        }

        return $text;
    }

    /**
     * Fetch an active template by its machine key (null when missing/inactive).
     */
    public static function findByKey(string $key): ?self
    {
        return static::where('key', $key)->where('status', 1)->first();
    }

    protected static function newFactory()
    {
        return EmailTemplateFactory::new();
    }
}
