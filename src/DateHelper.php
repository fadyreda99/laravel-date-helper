<?php

namespace Fadyreda99\DateHelper;

use Carbon\Carbon;
use DateTimeInterface;

class DateHelper
{
    public static function toMysqlDate($date): ?string
    {
        if (!$date && $date !== '0' && $date !== 0) {
            return null;
        }

        if ($date instanceof DateTimeInterface) {
            return $date->format('Y-m-d');
        }

        $raw = (string) $date;
        $raw = trim($raw);
        $raw = preg_replace('/[\x{00A0}\s]+/u', ' ', $raw);
        if ($raw === '') return null;

        $minYear = 1900;
        $maxYear = (int) date('Y') + 5;

        $arabicNumbers   = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
        $persianNumbers  = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
        $englishNumbers  = ['0','1','2','3','4','5','6','7','8','9'];
        $raw = str_replace($arabicNumbers, $englishNumbers, $raw);
        $raw = str_replace($persianNumbers, $englishNumbers, $raw);

        $arabicMonths = [
            'يناير'  => 'January','فبراير' => 'February','مارس' => 'March',
            'أبريل'  => 'April','ابريل'   => 'April','مايو' => 'May',
            'يونيو'  => 'June','يوليو'   => 'July','أغسطس' => 'August',
            'اغسطس'  => 'August','سبتمبر' => 'September','أكتوبر' => 'October',
            'اكتوبر' => 'October','نوفمبر' => 'November','ديسمبر' => 'December',
        ];
        $raw = str_replace(array_keys($arabicMonths), array_values($arabicMonths), $raw);
        $raw = preg_replace('/\b(0?[1-9]|[12][0-9]|3[01])(st|nd|rd|th)\b/i', '$1', $raw);
        $raw = str_replace(',', ' ', $raw);
        $raw = trim($raw);
        $rawDateOnly = preg_replace('/\b[T\s]\d{1,2}:\d{2}(:\d{2})?(\.\d+)?([+\-]\d{2}(:\d{2})?)?\b/u', '', $raw);
        $rawDateOnly = trim($rawDateOnly);
        if ($rawDateOnly === '') $rawDateOnly = $raw;

        $isYearInRange = function (Carbon $c) use ($minYear, $maxYear) {
            $y = (int) $c->format('Y');
            return ($y >= $minYear && $y <= $maxYear);
        };

        if (ctype_digit($rawDateOnly)) {
            $len = strlen($rawDateOnly);
            if ($len === 8) {
                try {
                    $c = Carbon::createFromFormat('Ymd', $rawDateOnly);
                    $errors = Carbon::getLastErrors();
                    if ($c && empty($errors['warnings']) && empty($errors['errors']) && $isYearInRange($c)) {
                        return $c->toDateString();
                    }
                } catch (\Exception $e) {}
            }
            if ($len >= 13) {
                $ts = (int) floor((int)$rawDateOnly / 1000);
                try {
                    $c = Carbon::createFromTimestamp($ts);
                    if ($isYearInRange($c)) return $c->toDateString();
                } catch (\Exception $e) {}
            }
            if ($len === 10) {
                try {
                    $c = Carbon::createFromTimestamp((int)$rawDateOnly);
                    if ($isYearInRange($c)) return $c->toDateString();
                } catch (\Exception $e) {}
            }
            return null;
        }

        $formats = [
            'Y-m-d','Y/m/d','Y.m.d','Ymd',
            'd-m-Y','d/m/Y','d.m.Y','dmY',
            'm-d-Y','m/d/Y','m.d.Y',
            'F j, Y','F d, Y','M j, Y','M d, Y',
            'j F Y','d F Y','j M Y','d M Y',
            'd M Y','M d Y','d-M-Y','d.M.Y'
        ];

        foreach ($formats as $format) {
            try {
                $c = Carbon::createFromFormat($format, $rawDateOnly);
                $errors = Carbon::getLastErrors();
                if ($c && empty($errors['warnings']) && empty($errors['errors']) && $isYearInRange($c)) {
                    return $c->toDateString();
                }
            } catch (\Exception $e) {}
        }

        $prevHandler = set_error_handler(fn($errno, $errstr) => true, E_WARNING);
        try {
            $c = Carbon::parse($raw);
            if ($isYearInRange($c)) {
                restore_error_handler();
                return $c->toDateString();
            }
        } catch (\Exception $e) {}
        restore_error_handler();
        return null;
    }
}
