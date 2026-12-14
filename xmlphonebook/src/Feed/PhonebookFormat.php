<?php

namespace FreePBX\modules\Xmlphonebook\Feed;

enum PhonebookFormat: string
{
    case Grandstream = 'grandstream';
    case Yealink = 'yealink';
    case Cisco = 'cisco';
    case Snom = 'snom';
    case Polycom = 'polycom';
    case Zoiper = 'zoiper';
}
