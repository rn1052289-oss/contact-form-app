<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Contact extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'first_name',
        'last_name',
        'gender',
        'email',
        'tel',
        'address',
        'building',
        'detail',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)
            ->withTimestamps();
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $this->applyFilters(
            $query,
            $filters,
            false
        );
    }

    public function scopeFilterForApi(Builder $query, array $filters): Builder
    {
        return $this->applyFilters(
            $query,
            $filters,
            true
        );
    }

    private function applyFilters(
        Builder $query,
        array $filters,
        bool $emailUsesPartialMatch
    ): Builder {
        $keyword = $filters['keyword'] ?? null;
        $gender = (int) ($filters['gender'] ?? 0);
        $categoryId = $filters['category_id'] ?? null;
        $date = $filters['date'] ?? null;

        if ($keyword !== null && $keyword !== '') {
            // 「山田 太郎」のように空白（全角を含む）で区切られた語は、すべてを含むものに絞り込む
            $terms = preg_split('/[\s　]+/u', trim($keyword), -1, PREG_SPLIT_NO_EMPTY) ?: [$keyword];

            $query->where(function (Builder $query) use ($terms, $emailUsesPartialMatch) {
                $query->where(function (Builder $query) use ($terms, $emailUsesPartialMatch) {
                    foreach ($terms as $term) {
                        $query->where(function (Builder $query) use ($term, $emailUsesPartialMatch) {
                            $query
                                ->where('first_name', 'like', "%{$term}%")
                                ->orWhere('last_name', 'like', "%{$term}%")
                                ->orWhere(
                                    'email',
                                    $emailUsesPartialMatch ? 'like' : '=',
                                    $emailUsesPartialMatch ? "%{$term}%" : $term
                                );
                        });
                    }
                });

                // 「山田太郎」のように空白なしで入力された氏名にも一致させる
                $fullNameSql = $query->getConnection()->getDriverName() === 'sqlite'
                    ? 'first_name || last_name'
                    : 'CONCAT(first_name, last_name)';
                $query->orWhereRaw("{$fullNameSql} like ?", ['%'.implode('', $terms).'%']);
            });
        }

        if ($gender !== 0) {
            $query->where('gender', $gender);
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        if ($date) {
            $query->whereDate('created_at', $date);
        }

        return $query;
    }
}
