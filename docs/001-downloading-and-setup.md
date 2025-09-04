# 001 Downloading and Setting Up the Chinook Laravel Project

This tutorial assumes you already have a working local development environment for PHP & Laravel with a MySQL database. You can use Laragon, Laravel Herd, or any other tool of your choice. The project will use the address: https://chinook-00.test moving forward.

## Step 1: Download the Project

1. Go to the GitHub repository: https://github.com/kidino/chinook-laravel
2. Click the green "Code" button and select "Download ZIP".
3. Extract the ZIP file to your local development folder. For example, if you are using Laragon, extract it to `c:/laragon/www/chinook-00`.

	> **Note:** When extracting the ZIP file, you may find that it contains a folder (such as `chinook-laravel-main`) with all the project files inside. Make sure to move or extract the contents of that folder directly into your `chinook-00` project folder, so that files like `composer.json` and `README.md` are at the root of your project directory, not inside a nested folder.

## Step 2: Create an Empty Database

1. Open your database management tool (e.g., phpMyAdmin, HeidiSQL, or MySQL CLI).
2. Create a new empty database. You can name it `chinook` or any name you prefer (e.g., `chinook_00`).

## Step 3: Configure the .env File

1. In the project folder, locate the `.env.example` file.
2. Make a copy and rename it to `.env`.
3. Open the `.env` file and update the following lines to match your database credentials:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=chinook_00   # or your chosen database name
DB_USERNAME=root         # or your MySQL username
DB_PASSWORD=             # your MySQL password (leave blank if none)
```

4. Save the `.env` file.


## Step 4: Install Composer Dependencies

1. Open a terminal or command prompt in the project folder (`chinook-00`).
2. Run the following command to install PHP dependencies:

	```
	composer install
	```

## Step 5: Build Frontend Assets


This project uses Laravel Vite for frontend assets (CSS and JavaScript). It also uses DaisyUI, a Tailwind CSS component library, to provide ready-made UI components and styles for the application interface.

You need to install and build the frontend dependencies:

1. Install Node.js dependencies:

	```
	npm install
	```

2. Build the frontend assets for production:

	```
	npm run build
	```

   Or, if you are developing and want to watch for changes automatically:

	```
	npm run dev
	```

Continue with the next steps below.


## Step 6: Generate Application Key

Run the following command to generate the Laravel application key:

	```
	php artisan key:generate
	```



## Step 7: Set Up the Chinook Database Tables and Data

You must run both the Laravel migrations & seeders and the custom Chinook SQL command to fully set up the database for this project.

1. Run the migrations to create the application's tables (users, roles, etc.):

	```
	php artisan migrate
	```

2. Seed the database with sample data and create the admin account:

	```
	php artisan db:seed
	```

	This command will also create a default admin user that you can use to log in to the system:

	- **Name:** Admin
	- **Email:** admin@example.com
	- **Password:** password

3. Run the custom Chinook SQL command to create the Chinook-related tables and data:

	```
	php artisan chinook:execute-sql
	```

	This command will execute the SQL file located at `/database/sqldump/chinook.sql` and create all the Chinook tables and insert their data. It does not create the application's own tables (users, roles, etc.), so you must run the migrations and seeders first.

---

## About the Chinook Database

The Chinook database is a sample database designed for learning and practicing SQL and database concepts. It represents a digital media store, including tables for artists, albums, tracks, customers, invoices, and more. It is widely used in tutorials and educational materials for database and application development.

You can view the database relationship diagram in the PDF file located at:

`/database/sqldump/chinook.pdf`

This diagram provides a visual overview of how the tables are related.


## Step 8: Serve the Application

If you are using Laragon, the project should be accessible at https://chinook-00.test. If not, you can serve it manually:

```
php artisan serve
```

Then open the provided URL in your browser.

---

You have now set up the Chinook Laravel project and are ready to start learning!
