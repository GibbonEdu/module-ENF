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

namespace Gibbon\Module\EnrichmentandFlow\View;

use Gibbon\View\Page;
use Gibbon\Services\Format;
use Gibbon\UI\Chart\Chart;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\EnrichmentandFlow\ENFFormat;
use Gibbon\Module\EnrichmentandFlow\Domain\DailyPlannerGateway;
use Gibbon\Module\EnrichmentandFlow\Domain\SessionStudentGateway;

/**
 * StudentPlannerHistoryView
 *
 * Renders a student's planner history (chart, sessions/tasks, discussion).
 *
 * @version v1.4.09
 * @since   v1.4.09
 */
class StudentPlannerHistoryView
{
    protected $settingGateway;
    protected $dailyPlannerGateway;
    protected $sessionStudentGateway;

    protected $gibbonPersonID;
    protected $studentName;

    public function __construct(SettingGateway $settingGateway, DailyPlannerGateway $dailyPlannerGateway, SessionStudentGateway $sessionStudentGateway)
    {
        $this->settingGateway = $settingGateway;
        $this->dailyPlannerGateway = $dailyPlannerGateway;
        $this->sessionStudentGateway = $sessionStudentGateway;
    }

    public function setPerson($gibbonPersonID)
    {
        $this->gibbonPersonID = $gibbonPersonID;

        return $this;
    }

    public function setStudentName($studentName)
    {
        $this->studentName = $studentName;

        return $this;
    }

    public function compose(Page $page) : string
    {
        if (empty($this->gibbonPersonID)) {
            return '';
        }

        $output = '';

        $categories = $this->settingGateway->getSettingByScope('Enrichment and Flow', 'taskCategories');
        $categories = json_decode($categories ?? '', true) ?? [];
        $categories = array_combine(array_column($categories, 'category'), array_column($categories, 'color'));

        if (!empty($this->studentName)) {
            $output .= Format::heading($this->studentName, 'h3');
        }

        $plannerEntries = $this->dailyPlannerGateway->selectPlannerEntriesByStudent($this->gibbonPersonID)->fetchGrouped();
        $sessions = [];

        $chartLabels = $this->sessionStudentGateway->selectSessionFocusByStudent($this->gibbonPersonID)->fetchAll(\PDO::FETCH_COLUMN, 0);
        $chartData = array_combine($chartLabels, array_fill(0, count($chartLabels), 0));
        $chartColors = array_combine($chartLabels, array_fill(0, count($chartLabels), 0));

        foreach ($plannerEntries as $date => $discussion) {
            $sessions[$date] = $this->sessionStudentGateway->selectSessionsByStudentsAndDate($this->gibbonPersonID, $date)->fetchGroupedUnique();

            if (empty($sessions[$date])) continue;

            foreach ($sessions[$date] as $session) {
                $chartData[$session['focus']] = (($chartData[$session['focus']] ?? 0) + 1);
                $chartColors[$session['focus']] = ENFFormat::$sessionTypeColours[$session['type']] ?? '#cad5e2';
            }
        }

        $chart = Chart::create('unitStats', 'doughnut')
            ->setOptions([
                'height' => '240px',
                'legend' => [
                    'position' => 'right',
                ]
            ])
            ->setLabels($chartLabels)
            ->setColors(array_values($chartColors));

        $chart->addDataset('pie')
            ->setData($chartData);

        $output .= $chart->render().'<br><br>';

        foreach ($plannerEntries as $date => $discussion) {
            $plannerEntry = current($discussion);
            $taskCode = '';

            if (!empty($plannerEntry['enfPlannerEntryID'])) {
                $studentSessions = $sessions[$date] ?? [];

                if (!empty($studentSessions)) {
                    $taskCode = $page->fetchFromTemplate('sessions.twig.html', [
                        'sessions' => $studentSessions,
                        'types'    => ENFFormat::$sessionTypes,
                    ]);
                } else {
                    $tasks = $this->dailyPlannerGateway->selectPlannerTasksByEntry($plannerEntry['enfPlannerEntryID'])->fetchAll();

                    if (!empty($tasks)) {
                        $minutes = array_sum(array_column($tasks, 'minutes'));
                        $taskCode = $page->fetchFromTemplate('tasks.twig.html', [
                            'tasks' => $tasks,
                            'count' => count($tasks),
                            'minutes' => max($minutes, 140),
                            'totalMinutes' => $minutes,
                            'width' => 'w-64',
                            'categories' => $categories,
                        ]);
                    }
                }
            }

            $output .= '<div class="flex items-end justify-between w-full">'.Format::heading(Format::dateReadable($plannerEntry['date']), 'h4', 'mb-0 pb-0').$taskCode.'</div>';

            $discussion = array_map(function ($item) {
                $item['comment'] = Format::hyperlinkAll($item['comment'] ?? '');
                $item['type'] = '';
                return $item;
            }, $discussion);

            $output .= $page->fetchFromTemplate('ui/discussion.twig.html', [
                'discussion' => $discussion,
            ]);
        }

        if (empty($plannerEntries)) {
            $output .= $page->fetchFromTemplate('ui/discussion.twig.html', [
                'blankSlate' => __m('There is nothing here yet.'),
            ]);
        }

        return $output;
    }
}
