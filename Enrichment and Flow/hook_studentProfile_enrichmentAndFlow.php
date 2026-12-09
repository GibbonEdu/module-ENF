<?php
/*
Gibbon: the flexible, open school platform
Founded by Ross Parker at ICHK Secondary. Built by Ross Parker, Sandra Kuipers and the Gibbon community (https://gibbonedu.org/about/)
Copyright © 2010, Gibbon Foundation
Gibbon™, Gibbon Education Ltd. (Hong Kong)

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program. If not, see <http://www.gnu.org/licenses/>.
*/

use Gibbon\Services\Format;
use Gibbon\Services\ModuleLoader;
use Gibbon\Domain\User\UserGateway;
use Gibbon\Module\EnrichmentandFlow\View\StudentPlannerHistoryView;

$container->get(ModuleLoader::class)->registerModuleNamespace('Enrichment and Flow');
$container->get('twig')->getLoader()->prependPath($session->get('absolutePath').'/modules/Enrichment and Flow/templates');

$person = $container->get(UserGateway::class)->getByID($gibbonPersonID, ['preferredName', 'surname']);
$studentName = !empty($person) ? Format::name('', $person['preferredName'], $person['surname'], 'Student', false, true) : '';

echo $container->get(StudentPlannerHistoryView::class)
    ->setPerson($gibbonPersonID)
    ->setStudentName($studentName)
    ->compose($page);
