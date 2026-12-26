<?php
// Minimal DesignJsonValidator
namespace App\Services;

class DesignJsonValidator
{
    public static function validate($data)
    {
        return ['valid' => true, 'errors' => []];
    }
}
",