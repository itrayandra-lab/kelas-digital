<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One thing an assessment measures, e.g. "Problem solving" or "Sosial" (Introvert to Ekstrovert). Questions belong to a
 * dimension; a participant's result in it is the share of points earned there, and the weight is its share of the final score.
 */
class AssessmentDimension extends Model
{
    protected $fillable = ['course_id', 'name', 'pillar', 'weight', 'low_label', 'high_label', 'order'];

    /**
     * RayCorp Annual Human Assessment Master Blueprint V1.5, section 03: four pillars and their 12 dimensions, each
     * measured through 4 indicators. Weights are not here on purpose: the blueprint leaves them to DOC 03.
     */
    public const HUMAN_FRAMEWORK = [
        'Good Human' => [
            'D01 Integrity & Ethics' => 'Kejujuran; amanah dan menjaga kepercayaan; keadilan dan etika; keberanian menyampaikan kebenaran',
            'D09 Psychological Work Profile' => 'Pengendalian emosi dan ego; menghadapi tekanan pekerjaan; kedisiplinan dan pengendalian diri; kemandirian dan kematangan sikap',
            'D10 Empathy & Social Intelligence' => 'Empati dan memahami kondisi orang lain; saling menghargai; mendengarkan dan berkomunikasi; menghadapi perbedaan dan konflik',
        ],
        'Smart Human' => [
            'D06 Cognitive Intelligence' => 'Logika dan penalaran; kemampuan analisis; pemahaman informasi dan instruksi; berpikir kritis dan menarik kesimpulan',
            'D07 Accuracy & Attention' => 'Perhatian terhadap detail; ketepatan dan konsistensi; kemampuan menemukan kesalahan; kebiasaan memeriksa dan memastikan kembali',
            'D08 Problem Solving & Decision Making' => 'Mengenali masalah dan penyebabnya; mencari dan menentukan solusi; menentukan prioritas dan mengambil keputusan; memahami risiko, konsekuensi dan pencegahan',
        ],
        'Responsible Human' => [
            'D02 Responsibility & Accountability' => 'Tanggung jawab dan komitmen; ketuntasan pekerjaan; mengakui dan memperbaiki kesalahan; tidak menghindari atau melempar tanggung jawab',
            'D03 Ownership & Sense of Belonging' => 'Rasa memiliki dan kepedulian terhadap perusahaan; inisiatif dan proaktif; menjaga aset dan sumber daya perusahaan; kesediaan memberikan kontribusi lebih secara wajar',
            'D11 Organizational Intelligence' => 'Memahami hubungan dan tekanan antardepartemen; kolaborasi dan kesediaan membantu tim lain; mengutamakan kepentingan bersama daripada ego departemen; memahami dampak pekerjaan terhadap perusahaan',
        ],
        'Growing Human' => [
            'D04 Fighting Spirit' => 'Ketekunan dan tidak mudah menyerah; ketangguhan menghadapi kesulitan; semangat mencapai hasil; kemampuan bangkit dari kegagalan',
            'D05 Learning & Adaptability' => 'Kemauan dan inisiatif belajar; keterbukaan terhadap kritik dan koreksi; kemampuan belajar dari kesalahan; kemampuan beradaptasi dan memperbaiki diri',
            'D12 Professional Capability' => 'Kepatuhan terhadap prosedur dan kewenangan; kesadaran dan komitmen terhadap kualitas; pengelolaan pekerjaan dan efisiensi; perbaikan cara kerja dan pemanfaatan teknologi',
        ],
    ];

    protected $casts = ['weight' => 'integer'];

    /**
     * Adds the 12 Human Framework dimensions an assessment lacks, with weight 0 until DOC 03 sets them.
     * One the admin already made with the same code keeps its name and weight and only gets its pillar.
     */
    public static function installFramework(Course $course): int
    {
        $existing = $course->dimensions()->get()->keyBy(fn ($d) => strtoupper(substr($d->name, 0, 3)));
        $order = (int) $course->dimensions()->max('order');
        $added = 0;
        foreach (self::HUMAN_FRAMEWORK as $pillar => $dimensions) {
            foreach (array_keys($dimensions) as $name) {
                if ($mine = $existing->get(substr($name, 0, 3))) {
                    $mine->pillar ?? $mine->update(['pillar' => $pillar]);
                } else {
                    $course->dimensions()->create(['name' => $name, 'pillar' => $pillar, 'weight' => 0, 'order' => ++$order]);
                    $added++;
                }
            }
        }

        return $added;
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function questions()
    {
        return $this->hasMany(CourseQuestion::class, 'dimension_id');
    }

    /** "Ekstrovert" for 70%, "Introvert" for 30%: which end of the scale a result leans to, when both ends are named. */
    public function leaning(float $percent): ?string
    {
        return $percent >= 50 ? $this->high_label : $this->low_label;
    }
}
