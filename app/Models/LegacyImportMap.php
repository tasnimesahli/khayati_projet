<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LegacyImportMap extends Model
{
    use HasFactory;
    protected $table = 'legacy_import_map';
    protected $fillable = ['source','entity','legacy_id','new_id','row_checksum','imported_at'];
    protected function casts(): array { return ['imported_at' => 'datetime']; }
    
}
