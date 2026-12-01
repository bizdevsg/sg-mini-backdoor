<?php

namespace App\Http\Requests\BrochureVideo;

class UpdateBrochureVideoRequest extends StoreBrochureVideoRequest
{
    /**
     * ID video tidak bisa diubah: dipakai brosur dan data statistik.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return $this->contentRules();
    }
}
