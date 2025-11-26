<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Team;
use App\Models\Project;
use App\Models\Review;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create executives
        $executive1 = User::create([
            'name' => 'John Executive',
            'email' => 'executive@example.com',
            'password' => Hash::make('password'),
            'role' => 'executive',
        ]);

        $executive2 = User::create([
            'name' => 'Jane Executive',
            'email' => 'jane.executive@example.com',
            'password' => Hash::make('password'),
            'role' => 'executive',
        ]);

        // Create managers
        $manager1 = User::create([
            'name' => 'Bob Manager',
            'email' => 'manager1@example.com',
            'password' => Hash::make('password'),
            'role' => 'manager',
        ]);

        $manager2 = User::create([
            'name' => 'Alice Manager',
            'email' => 'manager2@example.com',
            'password' => Hash::make('password'),
            'role' => 'manager',
        ]);

        // Create associates
        $associate1 = User::create([
            'name' => 'Charlie Associate',
            'email' => 'associate1@example.com',
            'password' => Hash::make('password'),
            'role' => 'associate',
        ]);

        $associate2 = User::create([
            'name' => 'Diana Associate',
            'email' => 'associate2@example.com',
            'password' => Hash::make('password'),
            'role' => 'associate',
        ]);

        $associate3 = User::create([
            'name' => 'Eve Associate',
            'email' => 'associate3@example.com',
            'password' => Hash::make('password'),
            'role' => 'associate',
        ]);

        $associate4 = User::create([
            'name' => 'Frank Associate',
            'email' => 'associate4@example.com',
            'password' => Hash::make('password'),
            'role' => 'associate',
        ]);

        // Create teams
        $team1 = Team::create([
            'name' => 'Development Team',
            'description' => 'Main development team working on core products',
        ]);

        $team2 = Team::create([
            'name' => 'Marketing Team',
            'description' => 'Marketing and communications team',
        ]);

        $team3 = Team::create([
            'name' => 'Sales Team',
            'description' => 'Sales and customer relations team',
        ]);

        // Assign members to teams
        $team1->members()->attach($manager1->id, ['role' => 'manager']);
        $team1->members()->attach($associate1->id, ['role' => 'associate']);
        $team1->members()->attach($associate2->id, ['role' => 'associate']);

        $team2->members()->attach($manager2->id, ['role' => 'manager']);
        $team2->members()->attach($associate3->id, ['role' => 'associate']);
        $team2->members()->attach($associate4->id, ['role' => 'associate']);

        // Create projects
        $project1 = Project::create([
            'name' => 'E-Commerce Platform',
            'description' => 'Building a new e-commerce platform for online sales',
        ]);

        $project2 = Project::create([
            'name' => 'Mobile App',
            'description' => 'Developing a mobile application for iOS and Android',
        ]);

        $project3 = Project::create([
            'name' => 'Marketing Campaign',
            'description' => 'Q1 marketing campaign planning and execution',
        ]);

        // Assign teams to projects
        $project1->teams()->attach([$team1->id, $team2->id]);
        $project2->teams()->attach([$team1->id]);
        $project3->teams()->attach([$team2->id, $team3->id]);

        // Create internal advisors (associates/managers from other teams)
        $project1->internalAdvisors()->attach($associate3->id); // Associate from team2 advising on project1
        $project2->internalAdvisors()->attach($manager2->id); // Manager from team2 advising on project2

        // Create reviews
        // Review of project by associate
        Review::create([
            'reviewer_id' => $associate1->id,
            'reviewable_type' => Project::class,
            'reviewable_id' => $project1->id,
            'content' => 'Great project! The team collaboration is excellent and the progress is on track.',
            'rating' => 5,
        ]);

        // Review of manager by associate
        Review::create([
            'reviewer_id' => $associate1->id,
            'reviewable_type' => User::class,
            'reviewable_id' => $manager1->id,
            'content' => 'Bob is a great manager. Very supportive and provides clear guidance.',
            'rating' => 5,
        ]);

        // Review of project by manager
        Review::create([
            'reviewer_id' => $manager1->id,
            'reviewable_type' => Project::class,
            'reviewable_id' => $project1->id,
            'content' => 'The project is progressing well. Some challenges with integration but team is handling it well.',
            'rating' => 4,
        ]);

        // Review of associate by manager
        Review::create([
            'reviewer_id' => $manager1->id,
            'reviewable_type' => User::class,
            'reviewable_id' => $associate1->id,
            'content' => 'Charlie is doing excellent work. Very proactive and reliable.',
            'rating' => 5,
        ]);

        // Review of project by internal advisor
        Review::create([
            'reviewer_id' => $associate3->id,
            'reviewable_type' => Project::class,
            'reviewable_id' => $project1->id,
            'content' => 'As an advisor, I think the project could benefit from more user testing.',
            'rating' => 4,
        ]);

        // Review of project by another associate
        Review::create([
            'reviewer_id' => $associate2->id,
            'reviewable_type' => Project::class,
            'reviewable_id' => $project1->id,
            'content' => 'The project scope is clear and well-defined. Happy to be part of it.',
            'rating' => 5,
        ]);

        // Review of manager by another associate
        Review::create([
            'reviewer_id' => $associate2->id,
            'reviewable_type' => User::class,
            'reviewable_id' => $manager1->id,
            'content' => 'Bob provides good feedback and is always available for questions.',
            'rating' => 4,
        ]);

        // Review of project by manager from team2
        Review::create([
            'reviewer_id' => $manager2->id,
            'reviewable_type' => Project::class,
            'reviewable_id' => $project1->id,
            'content' => 'Cross-team collaboration is working smoothly. Great project management.',
            'rating' => 5,
        ]);

        $this->command->info('Database seeded successfully!');
        $this->command->info('Executive login: executive@example.com / password');
        $this->command->info('Manager login: manager1@example.com / password');
        $this->command->info('Associate login: associate1@example.com / password');
    }
}
