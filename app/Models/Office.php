<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Office extends Model
{
    /** Which role each office gets, and the prototype's names and user IDs. */
    public const DIRECTORY = [
        'iplan' => ['PRDP RPCO 5 — I-PLAN', 'TWG-IPLAN-05', 'admin', 'Admin / TA Lead', 'M. Cuya / J. Batanes / E. De La Cruz'],
        'hvcdp' => ['DA-RFO 5 — HVCDP', 'TWG-HVCDP-05', 'editor', 'Fund Lead / Prod', 'Engr. A. Salceda-Marco'],
        'amad' => ['DA-RFO 5 — AMAD (MDS)', 'TWG-AMAD-05', 'editor', 'Market Lead', 'Mr. P. Collao I / MDS Team'],
        'pmed' => ['DA-RFO 5 — PMED', 'TWG-PMED-05', 'editor', 'Stats & M&E', 'PMED Statistics Unit'],
        'research' => ['DA-RFO 5 — FOD Research', 'TWG-RES-05', 'editor', 'Tech & Cultivars', 'FOD Research Division'],
        'amia' => ['DA-RFO 5 — AMIA', 'TWG-AMIA-05', 'editor', 'CRVA & Climate', 'AMIA Regional Focal'],
        'plgu' => ['P/MLGU Provincial Focal', 'TWG-LGU-05', 'viewer', 'Field Verifier', '6-Province PAO/MAO Focals'],
    ];

    protected $guarded = [];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
