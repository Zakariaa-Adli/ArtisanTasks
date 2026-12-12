<?php  

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    /** @use HasFactory<\Database\Factories\TaskFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'status',
        'priority',
        'due_date',
    ];

    protected $casts = [
        'due_date' => 'date',
    ];

    // user_id is intentionally NOT in $fillable: ownership comes only from
    // the authenticated session (see TaskController@store), never from form
    // input, so a request cannot assign/transfer a task to another user.

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}