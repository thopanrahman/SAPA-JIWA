<?php

namespace Tests\Feature\Auth;

use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * V2 tidak memiliki dashboard atau hak istimewa per role.
 */
class RoleAccessTest extends TestCase
{
    use CreatesAccounts;
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        foreach ([
            route('dashboard'),
            route('profile.show'),
            route('student.complaints.index'),
            route('student.complaints.create'),
            route('student.conversation.show'),
            route('notifications.index'),
            route('issue-reports.create'),
        ] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_siswa_dan_guru_memakai_halaman_serta_fitur_yang_sama(): void
    {
        foreach ([User::ROLE_STUDENT, User::ROLE_TEACHER] as $role) {
            $user = $this->makeUser($role, ['email' => 'akses.'.$role.'@sapa-jiwa.test']);

            $this->actingAs($user)->get(route('dashboard'))->assertOk();
            $this->actingAs($user)->get(route('profile.show'))->assertOk();
            $this->actingAs($user)->get(route('profile.edit'))->assertOk();
            $this->actingAs($user)->get(route('student.complaints.index'))->assertOk();
            $this->actingAs($user)->get(route('student.complaints.create'))->assertOk();
            $this->actingAs($user)->get(route('student.announcements.index'))->assertOk();
            $this->actingAs($user)->get(route('notifications.index'))->assertOk();
            $this->actingAs($user)->get(route('issue-reports.create'))->assertOk();
            $this->actingAs($user)
                ->get(route('student.conversation.show'))
                ->assertRedirect(route('student.complaints.create'));
        }
    }

    public function test_guru_tidak_memiliki_hak_istimewa_atas_data_pengguna_lain(): void
    {
        $teacher = $this->makeUser(User::ROLE_TEACHER);
        $student = $this->makeUser(User::ROLE_STUDENT);

        $studentComplaint = Complaint::create([
            'student_user_id' => $student->user_id,
            'feeling' => 'sedih',
            'category' => 'akademik',
            'content' => 'Cerita pribadi siswa.',
        ]);

        $this->actingAs($teacher)
            ->get(route('student.complaints.show', $studentComplaint))
            ->assertForbidden();

        $studentConversation = Conversation::create(['student_user_id' => $student->user_id]);

        $this->actingAs($teacher)
            ->post(route('messages.store', $studentConversation), ['content' => 'Akses lintas akun.'])
            ->assertForbidden();

        $this->assertSame(0, $studentConversation->messages()->count());
    }

    public function test_route_admin_dan_guru_bk_v1_tidak_terdaftar(): void
    {
        foreach ([
            'admin.dashboard',
            'admin.users.index',
            'admin.classes.index',
            'admin.rosters.index',
            'counselor.dashboard',
            'counselor.complaints.index',
            'counselor.conversations.index',
            'counselor.students.index',
        ] as $routeName) {
            $this->assertFalse(Route::has($routeName), "Route {$routeName} tidak boleh ada di V2.");
        }

        $user = $this->makeUser(User::ROLE_TEACHER);
        $this->actingAs($user)->get('/admin')->assertNotFound();
        $this->actingAs($user)->get('/bk')->assertNotFound();
    }

    public function test_role_tidak_dapat_diubah_melalui_profil(): void
    {
        $user = $this->makeUser(User::ROLE_STUDENT);

        foreach ([User::ROLE_TEACHER, User::ROLE_SYSTEM_ADMIN, User::ROLE_COUNSELOR] as $role) {
            $this->actingAs($user)
                ->put(route('profile.update'), [
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $role,
                ])
                ->assertSessionHasErrors('role');

            $this->assertSame(User::ROLE_STUDENT, $user->fresh()->role);
        }
    }

    public function test_helper_role_lama_tidak_memberikan_hak_istimewa(): void
    {
        foreach ([User::ROLE_STUDENT, User::ROLE_TEACHER] as $role) {
            $user = $this->makeUser($role);

            $this->assertFalse($user->isCounselor());
            $this->assertFalse($user->isSystemAdmin());
            $this->assertSame('dashboard', $user->dashboardRouteName());
        }
    }
}
