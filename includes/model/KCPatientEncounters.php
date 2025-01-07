<?php


namespace Includes\model;

use Includes\baseClasses\KCAppModel;

class KCPatientEncounters extends KCAppModel
{

    public function __construct()
    {
        parent::__construct('patient_encounters');
    }

}
