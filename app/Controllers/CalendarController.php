<?php

declare(strict_types=1);
namespace App\Controllers;
use App\Core\Auth; use App\Core\Database; use App\Core\View; use App\Services\Audit; use DateTime;

final class CalendarController
{
    private static function allowed(): bool
    {
        return in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','main_leadership','discipleship_training','gen12_head_leader','gen12_group_leader','care_leader','administration_leader','sunday_school_leader','youth_leader','hospitality_leader','outreach_leader'], true);
    }

    public function index(): void
    {
        Auth::require('calendar');
        if (!self::allowed()) { http_response_code(403); (new View())->render('errors/403',['title'=>'Calendar restricted'],'app'); exit; }

        $month = preg_match('/^\d{4}-\d{2}$/', (string)($_GET['month'] ?? '')) ? $_GET['month'] : date('Y-m');
        $start = $month . '-01';
        $end = date('Y-m-t', strtotime($start));

        // Events for the month grid + agenda.
        $events = Database::all(
            "SELECT e.*, u.name AS leader_name FROM church_events e LEFT JOIN users u ON u.id=e.leader_id
             WHERE e.status != 'cancelled' AND (
               (e.event_date BETWEEN ? AND ?)
               OR (e.recurrence != 'none' AND e.event_date <= ? AND (e.recurrence_until IS NULL OR e.recurrence_until >= ?))
             ) ORDER BY e.event_date, e.start_time LIMIT 300",
            [$start, $end, $end, $start]
        );

        // Expand recurring events into the visible month.
        $expanded = [];
        foreach ($events as $ev) {
            if ($ev['recurrence'] === 'none') {
                if ($ev['event_date'] >= $start && $ev['event_date'] <= $end) $expanded[$ev['event_date']][] = $ev;
                continue;
            }
            $d = new DateTime($ev['event_date']);
            $limit = new DateTime($ev['recurrence_until'] ?: $end);
            $cap = new DateTime($end); if ($limit > $cap) $limit = $cap;
            $step = match($ev['recurrence']) { 'weekly' => '+1 week', 'monthly' => '+1 month', 'yearly' => '+1 year', default => null };
            if (!$step) continue;
            while ($d <= $limit) {
                $ds = $d->format('Y-m-d');
                if ($ds >= $start) { $copy = $ev; $copy['event_date'] = $ds; $expanded[$ds][] = $copy; }
                $d->modify($step);
            }
        }
        ksort($expanded);

        // Upcoming agenda (next 30 days, all events).
        $agenda = Database::all(
            "SELECT e.*, u.name AS leader_name FROM church_events e LEFT JOIN users u ON u.id=e.leader_id
             WHERE e.event_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) AND e.status='scheduled'
             ORDER BY e.event_date, e.start_time LIMIT 60"
        );

        (new View())->render('calendar/index', [
            'title'=>'Church Calendar','month'=>$month,'expanded'=>$expanded,'agenda'=>$agenda,
            'staff'=>Database::all('SELECT id,name FROM users WHERE is_active=1 ORDER BY name'),
            'departments'=>['Main Leadership','Discipleship Training','GEN12','Academy','Sunday School','Youth','Hospitality','Care & Follow-Up','Administration','Outreach','Finance','Pastoral'],
            'types'=>['Sunday Service','Prayer Meeting','Special Service','GEN12 Meeting','Academy Session','Leadership Meeting','Youth Event','Sunday School','Outreach Event','Conference','Celebration','Other'],
        ], 'app');
    }

    public function save(): void
    {
        Auth::require('calendar'); if(!self::allowed()){http_response_code(403);exit;}
        $id=(int)($_POST['event_id']??0);
        $title=trim((string)($_POST['title']??''));
        $date=trim((string)($_POST['event_date']??''));
        if($title===''||$date===''){flash('danger','Title and date required.');header('Location:'.url('/calendar'));exit;}

        // Conflict check: same venue+date overlapping time.
        $venue=trim((string)($_POST['venue']??''));
        $st=trim((string)($_POST['start_time']??''));$et=trim((string)($_POST['end_time']??''));
        if($venue&&$st&&$et){
            $conflict=Database::one("SELECT id,title,start_time,end_time FROM church_events WHERE event_date=? AND venue=? AND status!='cancelled' AND id!=? AND start_time<? AND (end_time IS NULL OR end_time>?)",
                [$date,$venue,$id,$et,$st]);
            if($conflict){flash('warning',"⚠ Scheduling conflict with \"{$conflict['title']}\" at {$venue} ({$conflict['start_time']}-{$conflict['end_time']}). Event saved anyway - please review.");}
        }

        $dept=in_array($_POST['department']??'', ['Main Leadership','Discipleship Training','GEN12','Academy','Sunday School','Youth','Hospitality','Care & Follow-Up','Administration','Outreach','Finance','Pastoral'],true)?$_POST['department']:null;
        $rec=in_array($_POST['recurrence']??'',['none','weekly','monthly','yearly'],true)?$_POST['recurrence']:'none';
        $data=[$title,trim((string)($_POST['description']??''))?:null,$date,$st?:null,$et?:null,$venue?:null,
            (int)($_POST['leader_id']??0)?:null,$dept,trim((string)($_POST['audience']??''))?:null,
            trim((string)($_POST['resources']??''))?:null,isset($_POST['registration_required'])?1:0,
            trim((string)($_POST['comms_required']??''))?:null,$rec,trim((string)($_POST['recurrence_until']??''))?:null];

        if($id){
            Database::run('UPDATE church_events SET title=?,description=?,event_date=?,start_time=?,end_time=?,venue=?,leader_id=?,department=?,audience=?,resources=?,registration_required=?,comms_required=?,recurrence=?,recurrence_until=? WHERE id=?',
                array_merge($data,[$id]));
        } else {
            Database::run('INSERT INTO church_events (title,description,event_date,start_time,end_time,venue,leader_id,department,audience,resources,registration_required,comms_required,recurrence,recurrence_until,status,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                array_merge($data,['scheduled',Auth::user()['id']??null]));
            // Notify department members.
            if($dept){
                foreach(Database::all("SELECT id FROM users WHERE is_active=1 AND role NOT IN ('member','visitor')") as $u)
                    Database::run('INSERT INTO notifications (user_id,type,message,link) VALUES (?,?,?,?)',
                        [$u['id'],'event',"New event: {$title} ({$date}) - {$dept}",url('/calendar')]);
            }
        }
        Audit::log('event_saved','calendar',"Event '{$title}' {$date}");flash('success','Event saved.');
        header('Location:'.url('/calendar?month='.substr($date,0,7)));exit;
    }

    public function status(int $id): void
    {
        Auth::require('calendar'); if(!self::allowed()){http_response_code(403);exit;}
        $s=in_array($_POST['status']??'',['scheduled','held','cancelled','postponed'],true)?$_POST['status']:'scheduled';
        Database::run('UPDATE church_events SET status=? WHERE id=?',[$s,$id]);
        Audit::log('event_status','calendar',"Event #{$id} → {$s}");flash('success','Status updated.');
        header('Location:'.url('/calendar'));exit;
    }
}
