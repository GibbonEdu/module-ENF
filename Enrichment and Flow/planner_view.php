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

use Gibbon\Module\EnrichmentandFlow\Domain\DailyPlannerGateway;
use Gibbon\Module\EnrichmentandFlow\View\StudentPlannerHistoryView;
use Gibbon\Services\Format;

if (isActionAccessible($guid, $connection2, '/modules/Enrichment and Flow/planner_view.php') == false) {
    // Access denied
    $page->addError(__('You do not have access to this action.'));
} else {
    $highestAction = getHighestGroupedAction($guid, '/modules/Enrichment and Flow/planner_view.php', $connection2);
    if (empty($highestAction)) {
        $page->addError(__('You do not have access to this action.'));
        return;
    }

    $dailyPlannerGateway = $container->get(DailyPlannerGateway::class);
    $gibbonSchoolYearID = $session->get('gibbonSchoolYearID');

    // Get current date and role category
    $roleCategory = $session->get('gibbonRoleIDCurrentCategory');
    $date = !empty($_GET['date'])? Format::dateConvert($_GET['date']) : date('Y-m-d');

    if ($highestAction == 'My Planner' || $roleCategory == 'Student') {
        $gibbonPersonID = $session->get('gibbonPersonID');
        $page->breadcrumbs->add(__m('My Planner'));
    } else if ($highestAction == 'Planner Overview') {
        $gibbonPersonID = $_REQUEST['gibbonPersonID'] ?? '';
        $page->breadcrumbs->add(__m('Planner Overview').' ('.Format::date($date).')')->add(__m('View All'));
    }

    if (empty($gibbonPersonID)) {
        $page->addError(__('You have not specified one or more required parameters.'));
        return;
    }

    $class = $dailyPlannerGateway->getENFClassByPerson($gibbonSchoolYearID, $gibbonPersonID);

    if (empty($class)) {
        $page->addAlert(__m('This section is only available to ENF students.'), 'empty');
        return;
    }

    $page->write($container->get(StudentPlannerHistoryView::class)
        ->setPerson($gibbonPersonID)
        ->setStudentName(Format::name('', $class['preferredName'], $class['surname'], 'Student', false, true))
        ->compose($page));
}
