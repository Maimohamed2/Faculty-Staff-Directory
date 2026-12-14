<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\FacultyController;
use App\Http\Controllers\ReferenceDataController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

/* The front end (HTML, css, js) is served from public/. These routes are its JSON API.
   They live in web.php, not api.php, because they need the session and CSRF protection. */
Route::get('/', fn () => redirect('/index.html'));

Route::prefix('api')->group(function () {
    // Auth (UC5, UC12)
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/logout', [AuthController::class, 'logout']);

    // Public, read-only (UC1 to UC4)
    Route::get('/universities', [SearchController::class, 'browseUniversities']);
    Route::get('/departments', [SearchController::class, 'departments']);
    Route::get('/courses', [SearchController::class, 'courses']);
    Route::get('/faculty', [SearchController::class, 'search']);
    Route::get('/faculty/{id}', [SearchController::class, 'viewProfile'])->whereNumber('id');

    // Admin only (BR1, FR11)
    Route::middleware('admin')->group(function () {
        Route::post('/faculty', [FacultyController::class, 'addFaculty']);
        Route::put('/faculty/{id}', [FacultyController::class, 'updateFaculty'])->whereNumber('id');
        Route::delete('/faculty/{id}', [FacultyController::class, 'deleteFaculty'])->whereNumber('id');

        Route::post('/universities', [ReferenceDataController::class, 'manageUniversity']);
        Route::put('/universities/{id}', [ReferenceDataController::class, 'manageUniversity'])->whereNumber('id');
        Route::delete('/universities/{id}', [ReferenceDataController::class, 'manageUniversity'])->whereNumber('id');

        Route::post('/departments', [ReferenceDataController::class, 'manageDepartment']);
        Route::put('/departments/{id}', [ReferenceDataController::class, 'manageDepartment'])->whereNumber('id');
        Route::delete('/departments/{id}', [ReferenceDataController::class, 'manageDepartment'])->whereNumber('id');

        Route::post('/courses', [ReferenceDataController::class, 'manageCourse']);
        Route::put('/courses/{id}', [ReferenceDataController::class, 'manageCourse'])->whereNumber('id');
        Route::delete('/courses/{id}', [ReferenceDataController::class, 'manageCourse'])->whereNumber('id');
    });
});
