<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Course;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\University;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DirectoryApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function admin(): static
    {
        return $this->actingAs(Admin::where('username', 'admin')->first());
    }

    private function payload(array $over = []): array
    {
        $dept = Department::where('name', 'Computer Science')->first();

        return array_merge([
            'full_name' => 'New Person',
            'email' => 'new.person@example.edu',
            'title' => 'Lecturer',
            'expertise' => 'Testing',
            'department_id' => $dept->department_id,
        ], $over);
    }

    // ---- public side (UC1 to UC4) ----

    public function test_search_by_name_and_by_course(): void
    {
        $this->getJson('/api/faculty?q=Mona')->assertOk()->assertJsonPath('total', 1);
        $this->getJson('/api/faculty?q=Software Engineering')->assertOk()->assertJsonStructure([
            'data' => [['faculty_id', 'full_name', 'email', 'department', 'university', 'courses']],
            'current_page', 'last_page', 'total',
        ]);
        $this->getJson('/api/faculty?q=CS101')->assertOk()->assertJsonPath('total', 2);
    }

    public function test_percent_sign_is_not_a_wildcard(): void
    {
        $this->getJson('/api/faculty?q=%25')->assertOk()->assertJsonPath('total', 0);
    }

    public function test_filters_and_paging(): void
    {
        $this->getJson('/api/faculty')->assertOk()
            ->assertJsonPath('total', 12)->assertJsonPath('last_page', 2)->assertJsonCount(10, 'data');
        $this->getJson('/api/faculty?page=2')->assertJsonCount(2, 'data');

        $asu = University::where('name', 'Ain Shams University')->first();
        $this->getJson('/api/faculty?university_id=' . $asu->university_id)->assertJsonPath('total', 4);
        $this->getJson('/api/faculty?expertise=databases')->assertOk()->assertJsonPath('total', 3);
    }

    public function test_profile_and_missing_profile(): void
    {
        $f = Faculty::first();
        $this->getJson('/api/faculty/' . $f->faculty_id)->assertOk()
            ->assertJsonPath('email', $f->email)->assertJsonPath('photo_url', null);
        $this->getJson('/api/faculty/99999')->assertStatus(404)->assertJsonStructure(['message']);
    }

    public function test_browse_lists(): void
    {
        $this->getJson('/api/universities')->assertOk()->assertJsonCount(2);
        $cu = University::where('name', 'Cairo University')->first();
        $this->getJson('/api/departments?university_id=' . $cu->university_id)->assertJsonCount(2);
        $this->getJson('/api/courses?university_id=' . $cu->university_id)->assertJsonCount(3);
    }

    // ---- login (UC5) ----

    public function test_login_ok_wrong_password_and_me(): void
    {
        $this->getJson('/api/me')->assertStatus(401);
        $this->postJson('/api/login', ['username' => 'admin', 'password' => 'wrong'])
            ->assertStatus(401)->assertJsonPath('message', 'Invalid username or password.');
        $this->postJson('/api/login', ['username' => 'nobody', 'password' => 'admin123'])
            ->assertStatus(401)->assertJsonPath('message', 'Invalid username or password.');
        $this->postJson('/api/login', ['username' => 'admin', 'password' => 'admin123'])
            ->assertOk()->assertJsonPath('username', 'admin');
        $this->getJson('/api/me')->assertOk();
        $this->postJson('/api/logout')->assertNoContent();
        $this->getJson('/api/me')->assertStatus(401);
    }

    public function test_password_is_stored_hashed(): void
    {
        $this->assertNotSame('admin123', Admin::first()->password_hash);
    }

    // ---- admin rules (BR1, BR4, BR5, BR6) ----

    public function test_visitor_cannot_write(): void
    {
        $this->postJson('/api/faculty', $this->payload())->assertStatus(401);
        $this->deleteJson('/api/faculty/' . Faculty::first()->faculty_id)->assertStatus(401);
        $this->postJson('/api/universities', ['name' => 'X'])->assertStatus(401);
    }

    public function test_add_update_delete_faculty(): void
    {
        $course = Course::where('code', 'CS101')->first();
        $id = $this->admin()->postJson('/api/faculty', $this->payload(['course_ids' => [$course->course_id]]))
            ->assertStatus(201)->assertJsonPath('courses.0.code', 'CS101')->json('faculty_id');

        /* The front end sends updates as a form POST with _method=PUT. */
        $this->admin()->post('/api/faculty/' . $id, $this->payload(['_method' => 'PUT', 'full_name' => 'Renamed']), ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('full_name', 'Renamed')->assertJsonCount(0, 'courses');   // no ids = no courses

        $this->admin()->deleteJson('/api/faculty/' . $id)->assertNoContent();
        $this->assertDatabaseMissing('faculty', ['faculty_id' => $id]);
    }

    public function test_duplicate_email_and_missing_fields(): void
    {
        $this->admin()->postJson('/api/faculty', $this->payload(['email' => 'sample1@example.edu']))
            ->assertStatus(422)->assertJsonValidationErrors(['email']);
        $this->admin()->postJson('/api/faculty', ['email' => 'not-an-email'])
            ->assertStatus(422)->assertJsonValidationErrors(['full_name', 'email', 'department_id']);
    }

    public function test_course_from_another_university_is_rejected(): void
    {
        $other = Course::where('code', 'CSC210')->first();   // Ain Shams; the department is Cairo University
        $this->admin()->postJson('/api/faculty', $this->payload(['course_ids' => [$other->course_id]]))
            ->assertStatus(422)->assertJsonValidationErrors(['course_ids']);
    }

    public function test_delete_blocked_when_records_are_linked(): void
    {
        $cu = University::where('name', 'Cairo University')->first();
        $this->admin()->deleteJson('/api/universities/' . $cu->university_id)->assertStatus(409);

        $dept = Department::where('university_id', $cu->university_id)->where('name', 'Computer Science')->first();
        $this->admin()->deleteJson('/api/departments/' . $dept->department_id)->assertStatus(409);
    }

    public function test_reference_data_crud_and_uniqueness(): void
    {
        $uni = $this->admin()->postJson('/api/universities', ['name' => 'New Uni', 'city' => 'Alex'])
            ->assertStatus(201)->json('university_id');
        $this->admin()->postJson('/api/universities', ['name' => 'New Uni'])->assertStatus(422);

        $dept = $this->admin()->postJson('/api/departments', ['name' => 'Physics', 'university_id' => $uni])
            ->assertStatus(201)->json('department_id');
        $this->admin()->postJson('/api/departments', ['name' => 'Physics', 'university_id' => $uni])->assertStatus(422);

        $course = $this->admin()->postJson('/api/courses', ['code' => 'PH1', 'name' => 'Mechanics', 'university_id' => $uni])
            ->assertStatus(201)->json('course_id');
        $this->admin()->postJson('/api/courses', ['code' => 'PH1', 'name' => 'Other', 'university_id' => $uni])->assertStatus(422);

        $this->admin()->putJson('/api/courses/' . $course, ['code' => 'PH1', 'name' => 'Mechanics 2', 'university_id' => $uni])
            ->assertOk()->assertJsonPath('name', 'Mechanics 2');

        $this->admin()->deleteJson('/api/courses/' . $course)->assertNoContent();
        $this->admin()->deleteJson('/api/departments/' . $dept)->assertNoContent();
        $this->admin()->deleteJson('/api/universities/' . $uni)->assertNoContent();
    }
}
