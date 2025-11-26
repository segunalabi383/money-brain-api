# Money for Brains API

A REST API service for managing employee reviews of projects, team members, and managers. Built with Laravel 10.

## Features

- **Role-based Access Control**: Three user roles (Executive, Manager, Associate) with different permissions
- **Team Management**: Create teams with managers and associates
- **Project Management**: Assign multiple teams to projects, support for cross-team collaboration
- **Review System**: Employees can review projects, team members, and managers
- **Internal Advisors**: Managers and associates can take temporary advisory roles on other teams' projects
- **Privacy Controls**: Only executives can see reviewer names; others see anonymous reviews

## Requirements

- PHP >= 8.1
- MySQL >= 5.7 or MariaDB >= 10.3
- Composer
- Node.js and NPM (for frontend assets, if needed)

## Installation

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd money-brain-api
   ```

2. **Install PHP dependencies**
   ```bash
   composer install
   ```

3. **Install Node dependencies** (optional, for frontend assets)
   ```bash
   npm install
   ```

4. **Environment Setup**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

5. **Configure Database**
   
   Edit `.env` file and set your database credentials:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=money_brain
   DB_USERNAME=your_username
   DB_PASSWORD=your_password
   ```

6. **Run Migrations**
   ```bash
   php artisan migrate
   ```

7. **Seed Database** (creates sample data)
   ```bash
   php artisan db:seed
   ```

8. **Start Development Server**
   ```bash
   php artisan serve
   ```

   The API will be available at `http://localhost:8000`

## API Endpoints

### Authentication

- `POST /api/register` - Register a new user
- `POST /api/login` - Login and get access token
- `POST /api/logout` - Logout (requires authentication)
- `GET /api/me` - Get authenticated user (requires authentication)

### Users (Executive Only)

- `GET /api/users` - List all users
- `POST /api/users` - Create a new user
- `GET /api/users/{id}` - Get user details
- `PUT /api/users/{id}` - Update user
- `DELETE /api/users/{id}` - Delete user

### Teams (Executive Only)

- `GET /api/teams` - List all teams
- `POST /api/teams` - Create a new team
- `GET /api/teams/{id}` - Get team details
- `PUT /api/teams/{id}` - Update team
- `DELETE /api/teams/{id}` - Delete team
- `POST /api/teams/{id}/assign-user` - Assign user to team
- `DELETE /api/teams/{id}/remove-user/{user}` - Remove user from team

### Projects

- `GET /api/projects` - List projects (filtered by role)
- `POST /api/projects` - Create project (Executive only)
- `GET /api/projects/{id}` - Get project details
- `PUT /api/projects/{id}` - Update project (Executive only)
- `DELETE /api/projects/{id}` - Delete project (Executive only)
- `POST /api/projects/{id}/assign-teams` - Assign teams to project (Executive only)

### Internal Advisors (Executive Only)

- `POST /api/projects/{id}/internal-advisors` - Assign internal advisor
- `DELETE /api/projects/{id}/internal-advisors/{user}` - Remove internal advisor
- `GET /api/projects/{id}/internal-advisors` - List internal advisors

### Reviews

- `GET /api/reviews` - List reviews (filtered by role and permissions)
- `POST /api/reviews` - Create a review
- `GET /api/reviews/{id}` - Get review details
- `PUT /api/reviews/{id}` - Update review (only by reviewer)
- `DELETE /api/reviews/{id}` - Delete review (reviewer or executive)

## Authentication

All protected endpoints require authentication using Laravel Sanctum. Include the token in the Authorization header:

```
Authorization: Bearer {your_token}
```

## User Roles and Permissions

### Executive
- Full access to all resources
- Can create users, teams, and projects
- Can assign users to teams and teams to projects
- Can assign internal advisors
- Can see all reviews with reviewer names
- Can delete any review (but cannot edit)

### Manager
- Can view their own teams and projects
- Can see reviews of themselves, their team members, and their projects
- Can create reviews for their projects and team members
- Can edit/delete their own reviews
- Can be assigned as internal advisor

### Associate
- Can view their team's projects
- Can see reviews of their team's projects and themselves
- Can create reviews for their projects and team members
- Can edit/delete their own reviews
- Can be assigned as internal advisor

### Internal Advisor
- Can view project reviews for projects they advise on
- Can create reviews for projects they advise on
- Cannot see reviewer names (unless executive)

## Sample Data

After running `php artisan db:seed`, you'll have:

**Test Users:**
- Executive: `executive@example.com` / `password`
- Manager: `manager1@example.com` / `password`
- Associate: `associate1@example.com` / `password`

**Sample Data Includes:**
- 2 Executives
- 2 Managers
- 4 Associates
- 3 Teams
- 3 Projects
- Multiple reviews

## Example API Usage

### Login
```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "executive@example.com",
    "password": "password"
  }'
```

### Create a Review (as authenticated user)
```bash
curl -X POST http://localhost:8000/api/reviews \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "reviewable_type": "App\\Models\\Project",
    "reviewable_id": 1,
    "content": "Great project!",
    "rating": 5
  }'
```

### Get Reviews
```bash
curl -X GET http://localhost:8000/api/reviews \
  -H "Authorization: Bearer {token}"
```

## Database Schema

- **users**: User accounts with roles (executive, manager, associate)
- **teams**: Team information
- **team_members**: Pivot table for team membership
- **projects**: Project information
- **project_teams**: Pivot table for team-project relationships
- **internal_advisors**: Pivot table for internal advisor assignments
- **reviews**: Reviews with polymorphic relationship (can review Projects or Users)

## Testing

Run the test suite:
```bash
php artisan test
```

## License

This project is part of a technical assessment.

## API Documentation (Swagger)

The API includes comprehensive Swagger/OpenAPI documentation. To set it up:

1. **Install the Swagger package** (if not already installed):
   ```bash
   composer require darkaonline/l5-swagger
   ```

2. **Publish the Swagger configuration**:
   ```bash
   php artisan vendor:publish --provider "L5Swagger\L5SwaggerServiceProvider"
   ```

3. **Generate the Swagger documentation**:
   ```bash
   php artisan l5-swagger:generate
   ```

4. **Access the Swagger UI**:
   Navigate to `http://localhost:8000/api/documentation` in your browser.

The Swagger documentation includes:
- All API endpoints with detailed descriptions
- Request/response schemas
- Authentication requirements
- Example requests and responses
- Try-it-out functionality for testing endpoints

## Notes

- All endpoints return JSON responses
- Review reviewer names are hidden from non-executives
- Executives can delete reviews but cannot edit them
- Users can only edit/delete their own reviews
- Internal advisors can review projects they advise on
