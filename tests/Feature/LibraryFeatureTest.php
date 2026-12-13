<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\BookSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibraryFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_domain_seeder_keeps_existing_books(): void
    {
        $oldBook = Book::create([
            'title' => 'Existing Library Book',
            'author' => 'Existing Author',
            'year' => 2001,
        ]);

        $this->seed(BookSeeder::class);

        $this->assertModelExists($oldBook);
        $this->assertDatabaseHas('books', [
            'title' => 'Frankenstein',
            'author' => 'Mary Shelley',
        ]);
        $this->assertSame(39, Book::count());
    }

    public function test_guest_can_view_catalog_but_cannot_create_a_book(): void
    {
        $response = $this->get(route('books.index'));
        $catalogUrl = route('books.index');

        $response->assertOk();
        $response->assertSee('class="navbar-brand fw-bold" href="'.$catalogUrl.'">Library System</a>', false);
        $response->assertDontSee('class="nav-link" href="'.$catalogUrl.'">Catalog</a>', false);
        $response->assertSee('class="btn btn-login"', false);
        $response->assertSee('class="btn btn-positive rounded-pill"', false);
        $response->assertSee('id="categoryDropdown"', false);
        $response->assertSee('id="sortDropdown"', false);
        $response->assertSee('bootstrap.bundle.min.js', false);
        $response->assertDontSee('<button class="navbar-toggler', false);
        $response->assertDontSee('id="mainNavbar"', false);
        $this->get(route('books.create'))->assertRedirect(route('login'));

        foreach (['user', 'admin'] as $role) {
            $response = $this->actingAs(User::factory()->create(['role' => $role]))
                ->get(route('books.index'));

            $response->assertOk();
            $response->assertSee('class="navbar-brand fw-bold" href="'.$catalogUrl.'">Library System</a>', false);
            $response->assertDontSee('class="nav-link" href="'.$catalogUrl.'">Catalog</a>', false);
            $response->assertSee('id="categoryDropdown"', false);
            $response->assertSee('id="sortDropdown"', false);
            $response->assertSee('class="navbar-toggler btn btn-dropdown"', false);
            $response->assertSee('data-bs-target="#mainNavbar"', false);
            $response->assertSee('aria-controls="mainNavbar"', false);
            $response->assertSee('id="mainNavbar"', false);
            $response->assertSee('aria-label="Notifications"', false);
            $response->assertSee('bootstrap.bundle.min.js', false);
            $response->assertSee('class="nav-link" href="'.route('loans.index').'">My Loans</a>', false);
            $response->assertSee('class="nav-link" href="'.route('reservations.index').'">My Reservations</a>', false);
            $response->assertSee('class="nav-link" href="'.route('favorites.index').'">Favorites</a>', false);
            $response->assertDontSee('class="nav-link" href="'.route('profile.notifications').'">Notifications</a>', false);
            $response->assertSee('class="dropdown-item text-center" href="'.route('profile.notifications').'">View all notifications</a>', false);
            $response->assertSee('Logout');

            if ($role === 'admin') {
                $response->assertSee('Manage');
            } else {
                $response->assertDontSee('Manage');
            }
        }
    }

    public function test_catalog_dropdowns_keep_selected_query_values(): void
    {
        $category = Category::create(['name' => 'Fantasy']);

        $response = $this->get(route('books.index', [
            'category' => $category->id,
            'sort' => 'year_desc',
        ]));

        $response->assertOk();
        $response->assertSee('name="category" value="'.$category->id.'"', false);
        $response->assertSee('name="sort" value="year_desc"', false);
        $response->assertSee('id="categoryDropdownLabel" data-catalog-dropdown-label>Fantasy</span>', false);
        $response->assertSee('id="sortDropdownLabel" data-catalog-dropdown-label>Newest year</span>', false);
        $response->assertDontSee('<select', false);
    }

    public function test_regular_user_cannot_open_admin_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_can_create_a_book_and_copy(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Fantasy']);

        $response = $this->actingAs($admin)->post(route('books.store'), [
            'title' => 'The Book of Tests',
            'author' => 'A. Tester',
            'isbn' => '9780000000001',
            'publisher' => 'Library Press',
            'synopsis' => 'A test catalog record.',
            'year' => 2026,
            'category_id' => $category->id,
            'copy_count' => 2,
        ]);

        $response->assertRedirect(route('books.index'));
        $book = Book::where('isbn', '9780000000001')->firstOrFail();
        $this->assertModelExists($book);
        $this->assertSame(2, $book->copies()->count());
    }

    public function test_user_can_borrow_an_available_copy(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $category = Category::create(['name' => 'Fiction']);
        $book = Book::create([
            'title' => 'Borrowable Book',
            'author' => 'Test Author',
            'year' => 2026,
            'category_id' => $category->id,
        ]);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'barcode' => 'BC-BORROW-1',
            'status' => 'available',
        ]);

        $response = $this->actingAs($user)->post(route('loans.borrow', $book));

        $response->assertRedirect();
        $this->assertDatabaseHas('loans', [
            'user_id' => $user->id,
            'book_copy_id' => $copy->id,
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('book_copies', [
            'id' => $copy->id,
            'status' => 'borrowed',
        ]);
    }

    public function test_user_can_add_and_remove_a_favorite(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $book = Book::create([
            'title' => 'Favorite Book',
            'author' => 'Test Author',
        ]);

        $this->actingAs($user)
            ->post(route('favorites.toggle', $book))
            ->assertRedirect();

        $this->assertDatabaseHas('favorites', [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);

        $this->actingAs($user)
            ->post(route('favorites.toggle', $book))
            ->assertRedirect();

        $this->assertDatabaseMissing('favorites', [
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);
    }

    public function test_registration_creates_a_user_role(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'New Member',
            'email' => 'new.member@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('books.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'new.member@example.com',
            'role' => 'user',
        ]);
    }

    public function test_login_and_logout_work(): void
    {
        $user = User::factory()->create([
            'email' => 'login.member@example.com',
            'password' => bcrypt('password'),
            'role' => 'user',
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('books.index'));

        $this->post(route('logout'))
            ->assertRedirect(route('books.index'))
            ->assertSessionHas('success', 'You have been logged out.');
        $this->assertGuest();
    }

    public function test_member_cannot_borrow_the_same_book_twice(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $book = Book::create(['title' => 'One Copy', 'author' => 'Author']);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'barcode' => 'BC-DUPLICATE',
            'status' => 'available',
        ]);
        Loan::create([
            'user_id' => $user->id,
            'book_copy_id' => $copy->id,
            'borrowed_at' => now()->toDateString(),
            'due_at' => now()->addDays(14)->toDateString(),
            'status' => 'active',
        ]);
        $copy->update(['status' => 'borrowed']);

        $this->actingAs($user)
            ->post(route('loans.borrow', $book))
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_member_with_unpaid_fine_limit_cannot_borrow(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $book = Book::create(['title' => 'Fine Blocked', 'author' => 'Author']);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'barcode' => 'BC-FINE-BLOCK',
            'status' => 'available',
        ]);
        $loan = Loan::create([
            'user_id' => $user->id,
            'book_copy_id' => $copy->id,
            'borrowed_at' => now()->subDays(20)->toDateString(),
            'due_at' => now()->subDays(6)->toDateString(),
            'status' => 'active',
        ]);
        Fine::create([
            'user_id' => $user->id,
            'loan_id' => $loan->id,
            'amount' => 100,
            'status' => 'unpaid',
        ]);

        $this->actingAs($user)
            ->post(route('loans.borrow', $book))
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_return_renews_reserves_and_cancels_work(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $book = Book::create(['title' => 'Loan Flow', 'author' => 'Author']);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'barcode' => 'BC-LOAN-FLOW',
            'status' => 'borrowed',
        ]);
        $loan = Loan::create([
            'user_id' => $user->id,
            'book_copy_id' => $copy->id,
            'borrowed_at' => now()->subDays(5)->toDateString(),
            'due_at' => now()->addDays(9)->toDateString(),
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->patch(route('loans.renew', $loan))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($user)
            ->patch(route('loans.return', $loan->fresh()))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseHas('book_copies', [
            'id' => $copy->id,
            'status' => 'available',
        ]);

        $reservation = Reservation::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'status' => 'waiting',
        ]);
        $this->actingAs($user)
            ->patch(route('reservations.cancel', $reservation))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => 'cancelled',
        ]);
    }

    public function test_regular_user_is_blocked_from_admin_routes_and_fine_actions(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $book = Book::create(['title' => 'Fine Book', 'author' => 'Author']);
        $copy = BookCopy::create([
            'book_id' => $book->id,
            'barcode' => 'BC-FINE-AUTH',
            'status' => 'available',
        ]);
        $loan = Loan::create([
            'user_id' => $user->id,
            'book_copy_id' => $copy->id,
            'borrowed_at' => now()->subDays(10)->toDateString(),
            'due_at' => now()->addDays(4)->toDateString(),
            'status' => 'active',
        ]);
        $fine = Fine::create([
            'user_id' => $user->id,
            'loan_id' => $loan->id,
            'amount' => 25,
            'status' => 'unpaid',
        ]);

        $this->actingAs($user)
            ->patch(route('fines.update', $fine), ['action' => 'paid'])
            ->assertForbidden();
    }

    public function test_admin_can_delete_a_book(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $book = Book::create(['title' => 'Delete Me', 'author' => 'Author']);

        $this->actingAs($admin)
            ->delete(route('books.destroy', $book))
            ->assertRedirect(route('books.index'))
            ->assertSessionHas('success');
        $this->assertModelMissing($book);
    }
}
