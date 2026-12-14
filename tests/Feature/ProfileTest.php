<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The signed-in user's own profile page: name, password and picture. */
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->user = User::create(['name' => 'Ann Admin', 'email' => 'ann@example.test', 'password' => 'old password 123']);
        $this->actingAs($this->user);
    }

    public function test_the_page_shows_the_user_and_the_sidebar_links_to_it(): void
    {
        $this->get('/profile')->assertOk()
            ->assertSee('Your profile')
            ->assertSee('ann@example.test')
            ->assertSee('value="Ann Admin"', false);

        $this->get('/uploads')->assertOk()->assertSee(route('profile.edit'));
    }

    public function test_guests_cannot_see_or_change_a_profile(): void
    {
        $this->signOut();

        $this->get('/profile')->assertRedirect('/login');
        $this->get('/profile/avatar')->assertRedirect('/login');
        $this->put('/profile', ['name' => 'X'])->assertRedirect('/login');
    }

    public function test_the_name_can_be_changed(): void
    {
        $this->put('/profile', ['name' => '  Ann Smith '])
            ->assertRedirect('/profile')->assertSessionHas('status');

        $this->assertSame('Ann Smith', $this->user->fresh()->name);

        $this->from('/profile')->put('/profile', ['name' => ''])->assertSessionHasErrorsIn('profile', 'name');
        $this->assertSame('Ann Smith', $this->user->fresh()->name);
    }

    public function test_a_new_password_needs_the_current_one_and_a_matching_confirmation(): void
    {
        $this->from('/profile')->put('/profile/password', [
            'current_password' => 'wrong password',
            'password' => 'brand new password', 'password_confirmation' => 'brand new password',
        ])->assertSessionHasErrorsIn('password', 'current_password');

        $this->from('/profile')->put('/profile/password', [
            'current_password' => 'old password 123',
            'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrorsIn('password', 'password');

        $this->from('/profile')->put('/profile/password', [
            'current_password' => 'old password 123',
            'password' => 'brand new password', 'password_confirmation' => 'not the same password',
        ])->assertSessionHasErrorsIn('password', 'password');

        $this->assertTrue(Hash::check('old password 123', $this->user->fresh()->password));
    }

    public function test_changing_the_password_signs_out_other_sessions(): void
    {
        // Production keeps sessions in the database; other sessions are dropped there.
        config(['session.driver' => 'database']);
        DB::table('sessions')->insert(['id' => 'other-device', 'user_id' => $this->user->id, 'payload' => '', 'last_activity' => time()]);
        $token = $this->user->remember_token;

        $this->put('/profile/password', [
            'current_password' => 'old password 123',
            'password' => 'brand new password', 'password_confirmation' => 'brand new password',
        ])->assertRedirect('/profile')->assertSessionHasNoErrors();

        $user = $this->user->fresh();
        $this->assertTrue(Hash::check('brand new password', $user->password));
        $this->assertNotSame($token, $user->remember_token);
        $this->assertFalse(DB::table('sessions')->where('id', 'other-device')->exists());
    }

    public function test_a_picture_is_uploaded_served_privately_replaced_and_removed(): void
    {
        $this->post('/profile/avatar', ['avatar' => UploadedFile::fake()->image('me.png', 200, 200)])
            ->assertRedirect('/profile')->assertSessionHasNoErrors();

        $first = $this->user->fresh()->avatar_path;
        $this->assertNotNull($first);
        Storage::disk('local')->assertExists($first);

        $this->get('/profile/avatar')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get('/uploads')->assertSee($this->user->fresh()->avatarUrl());

        // A new picture replaces the old file.
        $this->post('/profile/avatar', ['avatar' => UploadedFile::fake()->image('new.jpg', 300, 300)])->assertRedirect('/profile');
        $second = $this->user->fresh()->avatar_path;
        $this->assertNotSame($first, $second);
        Storage::disk('local')->assertMissing($first);

        $this->delete('/profile/avatar')->assertRedirect('/profile');
        $this->assertNull($this->user->fresh()->avatar_path);
        Storage::disk('local')->assertMissing($second);
        $this->get('/profile/avatar')->assertNotFound();
    }

    public function test_only_small_jpg_png_or_webp_pictures_are_accepted(): void
    {
        $svg = UploadedFile::fake()->createWithContent('me.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        foreach ([
            $svg,
            UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
            UploadedFile::fake()->image('huge.png', 200, 200)->size(3000),
        ] as $file) {
            $this->from('/profile')->post('/profile/avatar', ['avatar' => $file])->assertSessionHasErrorsIn('avatar', 'avatar');
        }

        $this->assertNull($this->user->fresh()->avatar_path);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }
}
