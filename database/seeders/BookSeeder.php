<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $books = [
            ['Mary Shelley', 1818, 'Frankenstein', 'Gothic', 'A scientist creates a living being from dead parts, then abandons it, with deadly consequences.'],
            ['Jane Austen', 1813, 'Pride and Prejudice', 'Romance', 'Elizabeth Bennet and the proud Mr. Darcy must get past their first impressions to find love.'],
            ['Herman Melville', 1851, 'Moby-Dick', 'Adventure', "Captain Ahab's obsessive hunt for the white whale that took his leg."],
            ['William Shakespeare', 1597, 'Romeo and Juliet', 'Drama', 'Two teenagers from feuding families fall in love, with tragic results.'],
            ['George Eliot', 1871, 'Middlemarch', 'Classic', 'The lives and ambitions of several residents of a provincial English town.'],
            ['Homer', -750, 'The Odyssey', 'Poetry', 'Odysseus struggles for ten years to return home after the Trojan War.'],
            ['Arthur Conan Doyle', 1902, 'The Hound of the Baskervilles', 'Mystery', 'Sherlock Holmes investigates a family curse involving a ghostly hound on the moors.'],
            ['Arthur Conan Doyle', 1887, 'A Study in Scarlet', 'Mystery', 'The first meeting of Holmes and Watson, and their first case together.'],
            ['Agatha Christie', 1920, 'The Mysterious Affair at Styles', 'Mystery', "Hercule Poirot's first case, a poisoning in a country house."],
            ['Bram Stoker', 1897, 'Dracula', 'Horror', 'A group of friends fights to stop a Transylvanian count from spreading evil in England.'],
            ['Oscar Wilde', 1890, 'The Picture of Dorian Gray', 'Gothic', 'A young man stays youthful while his portrait takes on the marks of his sins.'],
            ['Charlotte Brontë', 1847, 'Jane Eyre', 'Romance', 'An orphan becomes a governess and uncovers a dark secret at Thornfield Hall.'],
            ['Emily Brontë', 1847, 'Wuthering Heights', 'Gothic', 'A stormy, destructive love between Heathcliff and Catherine on the Yorkshire moors.'],
            ['Charles Dickens', 1861, 'Great Expectations', 'Classic', 'Pip, an orphan, rises to a new social class and learns who truly helped him.'],
            ['Charles Dickens', 1843, 'A Christmas Carol', 'Classic', 'A miser is visited by three ghosts who show him how to change.'],
            ['Mark Twain', 1876, 'The Adventures of Tom Sawyer', 'Adventure', "A mischievous boy's adventures along the Mississippi River."],
            ['Mark Twain', 1884, 'Adventures of Huckleberry Finn', 'Adventure', 'Huck and Jim, a runaway slave, travel down the river on a raft.'],
            ['Louisa May Alcott', 1868, 'Little Women', 'Coming-of-Age', 'The four March sisters grow up in Civil War-era New England.'],
            ['L.M. Montgomery', 1908, 'Anne of Green Gables', "Children's Fiction", 'An imaginative orphan girl wins over a family on Prince Edward Island.'],
            ['Lewis Carroll', 1865, "Alice's Adventures in Wonderland", 'Fantasy', 'Alice falls down a rabbit hole into a world of nonsense.'],
            ['L. Frank Baum', 1900, 'The Wonderful Wizard of Oz', 'Fantasy', 'Dorothy is swept to Oz and follows the yellow brick road to find the Wizard.'],
            ['Brothers Grimm', 1812, "Grimms' Fairy Tales", 'Fairy Tale', 'A collection of classic folk tales such as Hansel and Gretel and Rapunzel.'],
            ['Robert Louis Stevenson', 1883, 'Treasure Island', 'Adventure', 'A boy joins a voyage to find buried pirate treasure.'],
            ['Alexandre Dumas', 1844, 'The Count of Monte Cristo', 'Adventure', 'A wrongly imprisoned man escapes and plans an elaborate revenge.'],
            ['Jules Verne', 1870, 'Twenty Thousand Leagues Under the Seas', 'Sci-Fi', 'Captain Nemo takes captives on a voyage in his submarine, the Nautilus.'],
            ['Jules Verne', 1872, 'Around the World in Eighty Days', 'Adventure', 'Phileas Fogg bets he can circle the globe in just 80 days.'],
            ['H.G. Wells', 1895, 'The Time Machine', 'Sci-Fi', 'An inventor travels far into the future and finds a divided humanity.'],
            ['H.G. Wells', 1898, 'The War of the Worlds', 'Sci-Fi', 'Martians invade Earth and humanity struggles to survive.'],
            ['Gaston Leroux', 1910, 'The Phantom of the Opera', 'Mystery', 'A disfigured genius haunts the Paris Opera and obsesses over a young singer.'],
            ['F. Scott Fitzgerald', 1925, 'The Great Gatsby', 'Classic', 'A mysterious millionaire throws lavish parties to win back his lost love.'],
            ['Fyodor Dostoevsky', 1866, 'Crime and Punishment', 'Psychological Fiction', 'A poor student commits a murder and is consumed by guilt.'],
            ['Fyodor Dostoevsky', 1864, 'Notes from Underground', 'Psychological Fiction', 'A bitter, isolated narrator reflects on free will and society.'],
            ['Franz Kafka', 1915, 'The Metamorphosis', 'Psychological Fiction', 'Gregor Samsa wakes up one day transformed into a giant insect.'],
            ['James Joyce', 1914, 'Dubliners', 'Short Stories', 'Fifteen short stories about ordinary life in early 1900s Dublin.'],
            ['Niccolò Machiavelli', 1532, 'The Prince', 'Politics & Strategy', 'A practical guide to gaining and keeping political power.'],
            ['Marcus Aurelius', 180, 'Meditations', 'Philosophy', "The Roman emperor's personal notes on Stoic living and self-discipline."],
            ['Sun Tzu', -500, 'The Art of War', 'Politics & Strategy', 'Ancient principles of strategy, leadership and conflict.'],
            ['Charles Darwin', 1859, 'On the Origin of Species', 'Science', 'The theory of evolution through natural selection.'],
        ];

        $members = User::where('role', 'user')->whereNull('deactivated_at')->get();

        foreach ($books as [$author, $year, $title, $categoryName, $synopsis]) {
            $category = Category::firstOrCreate(['name' => $categoryName]);
            $book = Book::updateOrCreate(
                ['title' => $title, 'author' => $author],
                [
                    'year' => $year,
                    'category_id' => $category->id,
                    'synopsis' => $synopsis,
                    'read_url' => 'https://www.gutenberg.org/ebooks/search/?query='.urlencode($title.' '.$author),
                    'isbn' => null,
                    'publisher' => null,
                    'archived_at' => null,
                ],
            );

            if ($book->copies()->doesntExist()) {
                $copyCount = random_int(1, 5);
                for ($copyIndex = 0; $copyIndex < $copyCount; $copyIndex++) {
                    $roll = random_int(1, 100);
                    $status = match (true) {
                        $roll <= 60 => 'available',
                        $roll <= 85 => 'borrowed',
                        $roll <= 90 => 'reserved',
                        $roll <= 95 => random_int(0, 1) === 0 ? 'damaged' : 'repair',
                        default => 'lost',
                    };
                    $copy = BookCopy::create([
                        'book_id' => $book->id,
                        'barcode' => 'BC-'.Str::upper(Str::random(10)),
                        'status' => $status,
                    ]);

                    if ($status === 'borrowed' && $members->isNotEmpty()) {
                        $member = $members->random();
                        $isOverdue = random_int(1, 100) <= 20;
                        $borrowedAt = $isOverdue
                            ? now()->subDays(random_int(15, 20))
                            : now()->subDays(random_int(1, 13));
                        $dueAt = $borrowedAt->copy()->addDays(14);
                        $loan = Loan::create([
                            'user_id' => $member->id,
                            'book_copy_id' => $copy->id,
                            'borrowed_at' => $borrowedAt->toDateString(),
                            'due_at' => $dueAt->toDateString(),
                            'status' => 'active',
                        ]);
                        if ($dueAt->isPast()) {
                            $daysLate = $dueAt->diffInDays(now(), false);
                            Fine::create([
                                'user_id' => $member->id,
                                'loan_id' => $loan->id,
                                'amount' => max(1, $daysLate) * 5,
                                'status' => 'unpaid',
                            ]);
                        }
                    }

                    if ($status === 'reserved' && $members->isNotEmpty()) {
                        $member = $members->random();
                        Reservation::create([
                            'user_id' => $member->id,
                            'book_id' => $book->id,
                            'status' => 'ready',
                            'ready_at' => now(),
                            'expires_at' => now()->addDays(3),
                        ]);
                    }
                }
            }

            if ($book->availableCopiesCount() === 0) {
                $waitlistCount = random_int(1, 3);
                $waitlistMembers = $members->shuffle()->take(min($waitlistCount, $members->count()));
                foreach ($waitlistMembers as $position => $member) {
                    Reservation::firstOrCreate(
                        ['user_id' => $member->id, 'book_id' => $book->id],
                        ['status' => 'waiting'],
                    );
                }
            }
        }
    }
}
