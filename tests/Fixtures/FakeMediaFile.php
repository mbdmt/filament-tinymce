<?php

namespace Mbdmt\FilamentTinymce\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

/** Stand-in for Sanchaya's file model. */
class FakeMediaFile extends Model
{
    protected $table = 'media_files';

    protected $guarded = [];

    public $timestamps = false;
}
