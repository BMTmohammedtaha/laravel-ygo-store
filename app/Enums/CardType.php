<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumOptions;

enum CardType: string
{
    use HasEnumOptions;

    case NormalMonster = 'normal_monster';
    case EffectMonster = 'effect_monster';
    case RitualMonster = 'ritual_monster';
    case FusionMonster = 'fusion_monster';
    case SynchroMonster = 'synchro_monster';
    case XyzMonster = 'xyz_monster';
    case LinkMonster = 'link_monster';
    case Spell = 'spell';
    case Trap = 'trap';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $value): string => $value->value, self::cases());
    }
}
