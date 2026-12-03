<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title_id', 'title_en', 'desc_id', 'desc_en', 'file_path'])]
class TutorialVideo extends Model
{
    public const MAX_FILE_KILOBYTES = 102400;
}
