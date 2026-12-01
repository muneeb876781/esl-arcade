<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameVersion extends Model
{
    protected $fillable = [
        'game_id',
        'version',
        'path',
        'engine',
        'compression',
        'upload_path',
        'single_file',
        'has_bridge_calls',
        'file_count',
        'size_bytes',
        'uploaded_by',
        'notes',
    ];

    protected $casts = [
        'version'          => 'integer',
        'single_file'      => 'boolean',
        'has_bridge_calls' => 'boolean',
        'file_count'       => 'integer',
        'size_bytes'       => 'integer',
    ];

    public function game()
    {
        return $this->belongsTo(Game::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
