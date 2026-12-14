<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\University;
use Illuminate\Database\Seeder;

/* Invented sample data for demos and tests. Same data as the front end's mock.js. */
class DirectorySeeder extends Seeder
{
    public function run(): void
    {
        $cu = University::firstOrCreate(['name' => 'Cairo University'], ['city' => 'Giza', 'website' => 'https://cu.edu.eg']);
        $asu = University::firstOrCreate(['name' => 'Ain Shams University'], ['city' => 'Cairo', 'website' => 'https://www.asu.edu.eg']);

        $d1 = Department::firstOrCreate(['university_id' => $cu->university_id, 'name' => 'Computer Science']);
        $d2 = Department::firstOrCreate(['university_id' => $cu->university_id, 'name' => 'Information Systems']);
        $d3 = Department::firstOrCreate(['university_id' => $asu->university_id, 'name' => 'Computer Science']);

        $c = [];
        foreach ([
            ['CS101', 'Programming Fundamentals', $cu],
            ['CS301', 'Software Engineering', $cu],
            ['IS201', 'Database Systems', $cu],
            ['CSC210', 'Data Structures', $asu],
            ['CSC340', 'Artificial Intelligence', $asu],
        ] as [$code, $name, $uni]) {
            $c[$code] = Course::firstOrCreate(['university_id' => $uni->university_id, 'code' => $code], ['name' => $name]);
        }

        $depts = [$d1, $d2, $d3];
        $coursesByDept = [[$c['CS101'], $c['CS301']], [$c['IS201']], [$c['CSC210'], $c['CSC340']]];
        $names = ['Sample Ahmed Ali', 'Sample Mona Hassan', 'Sample Omar Adel', 'Sample Sara Nabil',
            'Sample Karim Fathy', 'Sample Nour Samir', 'Sample Hany Lotfy', 'Sample Dina Magdy',
            'Sample Tamer Said', 'Sample Rana Ashraf', 'Sample Youssef Amr', 'عينة هبة محمود'];
        $titles = ['Professor', 'Lecturer', 'TA'];
        $areas = ['Software Engineering', 'Databases', 'Artificial Intelligence', 'Networks'];

        foreach ($names as $i => $name) {
            $dept = $depts[$i % 3];
            $options = $coursesByDept[$i % 3];
            $f = Faculty::firstOrCreate(['email' => 'sample' . ($i + 1) . '@example.edu'], [
                'full_name' => $name,
                'title' => $titles[$i % 3],
                'expertise' => $areas[$i % 4],
                'department_id' => $dept->department_id,
            ]);
            $f->assignCourse([$options[$i % count($options)]->course_id]);
        }
    }
}
