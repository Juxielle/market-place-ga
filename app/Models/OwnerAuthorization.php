<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['reviewer_id', 'proof_reference', 'agreed_on', 'channel', 'scope'])]
#[Hidden(['proof_reference'])]
class OwnerAuthorization extends Model
{
    protected function casts(): array
    {
        return ['proof_reference' => 'encrypted', 'agreed_on' => 'date', 'scope' => 'array'];
    }
}
