<?php

use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StudyPlanController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/overview');

Route::get('/overview', [PageController::class, 'overview'])->name('overview');
Route::get('/profile', [PageController::class, 'profile'])->name('profile');
Route::get('/recommendations', [PageController::class, 'recommendations'])->name('recommendations');
Route::get('/pathways', [PageController::class, 'pathways'])->name('pathways');
Route::get('/insights', [PageController::class, 'insights'])->name('insights');
Route::get('/study-plan', [PageController::class, 'studyPlan'])->name('study-plan');

Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
Route::post('/recommendations/completed-courses/{course}', [ProfileController::class, 'completeCourse'])->name('recommendations.complete-course');
Route::delete('/recommendations/completed-courses/{entry}', [ProfileController::class, 'undoCompletedCourse'])->whereNumber('entry')->name('recommendations.undo-completed-course');
Route::get('/study-programs/{studyProgram}/courses', [ProfileController::class, 'courses'])->name('study-programs.courses');
Route::put('/study-plan', [StudyPlanController::class, 'update'])->name('study-plan.update');
