<?php

namespace App\Services;

use App\Models\BookVersion;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CatalogDraft
{
    public function validate(array $draft, BookVersion $edition): array
    {
        $id = ['required', 'string', 'alpha_dash:ascii', 'max:80'];
        $text = ['required', 'string', 'max:4000'];
        $page = 'pages.*.';
        $quiz = $page.'quizzes.*.';
        $option = $quiz.'options.*.';
        $data = Validator::make($draft, [
            'title' => ['required', 'string', 'max:160'],
            'synopsis' => $text,
            'entry_page_id' => $id,
            'pages' => 'required|array|list|max:100',
            'pages.*' => 'array:id,number,title,label,kind,body,ar_reference,marker_page,image_key,ar,links,quizzes',
            'pages.*.ar' => 'nullable|array:placement_id,asset_id,mode,vuforia_db,vuforia_target,hints',
            'pages.*.ar.hints' => 'sometimes|nullable|array|list|max:12',
            'pages.*.ar.hints.*' => 'array:id,title,body,anchor_x,anchor_y,anchor_z',
            'pages.*.links.*' => 'array:label,target_page_id',
            'pages.*.quizzes.*' => 'array:id,title,intro,question,hint,correct_option_id,options',
            'pages.*.quizzes.*.options.*' => 'array:id,label,text,next_page_id',
            $page.'id' => [...$id, 'distinct'],
            $page.'number' => 'required|integer|min:1|max:65535|distinct',
            $page.'title' => $text,
            $page.'label' => $text,
            $page.'kind' => 'required|in:quiz,story,ending',
            $page.'body' => 'present|nullable|string|max:20000',
            $page.'ar_reference' => 'present|nullable|string',
            $page.'marker_page' => 'present|nullable|integer',
            $page.'image_key' => 'sometimes|nullable|string|alpha_dash:ascii|max:80',
            $page.'ar.placement_id' => 'required_with:'.$page.'ar|string|alpha_dash:ascii|max:80|distinct',
            $page.'ar.asset_id' => 'required_with:'.$page.'ar|string|alpha_dash:ascii|max:40',
            $page.'ar.mode' => 'required_with:'.$page.'ar|in:observation,pra_ulasan,material,neutral',
            $page.'ar.vuforia_db' => 'nullable|string|max:160',
            $page.'ar.vuforia_target' => 'nullable|string|max:120',
            $page.'ar.hints.*.id' => ['required', 'string', 'alpha_dash:ascii', 'max:80'],
            $page.'ar.hints.*.title' => ['required', 'string', 'max:160'],
            $page.'ar.hints.*.body' => ['required', 'string', 'max:600'],
            $page.'ar.hints.*.anchor_x' => 'sometimes|nullable|numeric|between:-10,10',
            $page.'ar.hints.*.anchor_y' => 'sometimes|nullable|numeric|between:-10,10',
            $page.'ar.hints.*.anchor_z' => 'sometimes|nullable|numeric|between:-10,10',
            $page.'links' => 'present|array|list|max:80',
            $page.'links.*.label' => $text,
            $page.'links.*.target_page_id' => $id,
            $page.'quizzes' => 'present|array|list|max:15',
            $quiz.'id' => [...$id, 'distinct'],
            $quiz.'title' => $text,
            $quiz.'intro' => 'present|nullable|string|max:4000',
            $quiz.'question' => $text,
            $quiz.'hint' => $text,
            $quiz.'correct_option_id' => $id,
            $quiz.'options' => 'required|array|list|min:2|max:30',
            $option.'id' => $id,
            $option.'label' => $text,
            $option.'text' => $text,
            $option.'next_page_id' => $id,
        ])->validate();

        $graph = [];
        $ends = [];
        $markers = $edition->catalog['markers'];
        foreach ($data['pages'] as $i => $p) {
            $data['pages'][$i]['body'] ??= '';
            $key = $p['id'];
            $this->check(is_int($p['number']), "Nomor {$key} harus bilangan bulat.");
            $ar = $p['ar_reference'];
            $this->check($ar === null ? $p['marker_page'] === null :
                isset($markers[$ar]) && $markers[$ar] === $p['marker_page'], "Marker {$key} tidak terdaftar.");
            $this->check(($p['kind'] === 'quiz') === (bool) $p['quizzes'], "Tipe halaman {$key} tidak sesuai.");
            if (!empty($p['ar']['hints'])) {
                $hintIds = array_column($p['ar']['hints'], 'id');
                $this->check(count(array_unique($hintIds)) === count($hintIds), "ID hint AR ganda pada halaman {$key}.");
            }
            $graph[$key] = array_column($p['links'], 'target_page_id');
            foreach ($p['quizzes'] as $j => $q) {
                $data['pages'][$i]['quizzes'][$j]['intro'] ??= '';
                $ids = array_column($q['options'], 'id');
                $this->check(count(array_unique($ids)) === count($ids)
                    && count(array_unique(array_column($q['options'], 'label'))) === count($ids)
                    && in_array($q['correct_option_id'], $ids, true), "Opsi atau kunci {$q['id']} tidak valid.");
                array_push($graph[$key], ...array_column($q['options'], 'next_page_id'));
            }
            $this->check($p['kind'] === 'ending' || (bool) $graph[$key], "Periksa rute keluar {$key}.");
            if ($p['kind'] === 'ending') {
                $ends[] = $key;
            }
        }
        $pending = [$data['entry_page_id']];
        $seen = [];
        while ($pending) {
            $key = array_pop($pending);
            $this->check(isset($graph[$key]), "Halaman {$key} tidak ada.");
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                array_push($pending, ...$graph[$key]);
            }
        }
        $this->check($ends && count($seen) === count($graph), 'Semua halaman termasuk akhir harus terjangkau.');
        $this->check(in_array('quiz', array_column($data['pages'], 'kind'), true), 'Tambahkan kuis.');

        return $data;
    }

    private function check(bool $valid, string $message): void
    {
        if (!$valid) {
            throw ValidationException::withMessages(['draft' => $message]);
        }
    }
}
