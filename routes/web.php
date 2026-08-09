<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;


/*
|--------------------------------------------------------------------------
| Public Routes (No Authentication Required)
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return view('welcome');
});

Route::get('/loginroutes', function () {
    Auth::guard('student')->logout();
    Auth::guard('teacher')->logout();
    Auth::guard('psychologist')->logout();
    Auth::guard('web')->logout();
    return view('LoginRoutes');
})->name('login');

Route::get('/register', function () {
    return view('Student.Register');
});

// Login Pages
Route::get('/studentlogin', function () {
    return view('Student.login');
})->name('student.login');

Route::get('/teacherlogin', function () {
    return view('Teacher.login');
})->name('teacher.login');

Route::get('/psylogin', function () {
    return view('psy.login');
})->name('psychologist.login');

// Logout Route (Handles session clearing for all guards if needed)
Route::get('/logout', function () {
    Auth::guard('student')->logout();
    Auth::guard('teacher')->logout();
    Auth::guard('psychologist')->logout();
    Auth::guard('web')->logout();
    return redirect('/');
})->name('logout');
Route::get('/adminlogin', function () {
    return view('Admin.login');
})->name('admin.login');

/*
|--------------------------------------------------------------------------
| 1. ADMIN ROUTES (Protected by 'web' guard)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:admin'])->group(function () {
    Route::get('/admindashboard', function () {
        return view('Admin.dashboard');
    })->name('admin.dashboard');

    Route::get('/viewallcases', function () {
        return view('Admin.viewallcases');
    })->name('admin.cases');

    Route::get('/add_dept', function () {
        return view('Admin.add_dept');
    });
 Route::get('/graphs', function () {
        return view('Admin.graphs');
    });
    Route::get('/add_course', function () {
        return view('Admin.add_course');
    });

    Route::get('/add_teacher', function () {
        return view('Admin.add_teacher');
    });

    Route::get('/add_batch', function () {
        return view('Admin.add_batch');
    });

    Route::get('/add_psy', function () {
        return view('Admin.add_psy');
    });
     Route::get('/critical', function () {
        return view('Admin.critical');
    });

    Route::get('/evidences', function () {
        return view('Admin.evidences');
    })->name('evidences');
});


/*
|--------------------------------------------------------------------------
| 2. STUDENT ROUTES (Protected by 'student' guard)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:student'])->group(function () {
    Route::get('/home', function () {
        return view('Student.home');
    })->name('student.home');

    Route::get('/report', function () {
        return view('Student.report');
    });

    Route::get('/mycases', function () {
        return view('Student.mycases');
    });

    Route::get('/mymentors', function () {
        return view('Student.mymentors');
    });

    Route::get('/standardchat/{teacherId}', function ($teacherId) {
        return view('Student.standardchat', ['teacherId' => $teacherId]);
    });

    Route::get('/anonymouschat/{teacherId}', function ($teacherId) {
        return view('Student.anonymouschat', ['teacherId' => $teacherId]);
    });

    Route::get('/talktopsy', function () {
        return view('Student.talktopsy');
    });

    Route::get('/psyanonymouschat/{sessionId}', function ($sessionId) {
        return view('Student.psyanonymouschat', ['sessionId' => $sessionId]);
    });

    Route::get('/psystandardchat/{sessionId}', function ($sessionId) {
        return view('Student.psystandardchat', ['sessionId' => $sessionId]);
    });
});


/*
|--------------------------------------------------------------------------
| 3. TEACHER ROUTES (Protected by 'teacher' guard)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:teacher'])->group(function () {
    Route::get('/teacherhome', function () {
        return view('Teacher.home');
    })->name('teacher.home');

    Route::get('/teacherstandardchat/{sessionId}', function ($sessionId) {
        return view('Teacher.standardchat', ['sessionId' => $sessionId]);
    });

    Route::get('/teacheranonymouschat/{sessionId}', function ($sessionId) {
        return view('Teacher.anonymouschat', ['sessionId' => $sessionId]);
    });

    Route::get('/assignedcases', function () {
        return view('Teacher.assignedcases');
    });

    Route::get('/mymentees', function () {
        return view('Teacher.mentees');
    })->name('teacher.mymentees');
});


/*
|--------------------------------------------------------------------------
| 4. COUNSELOR / PSYCHOLOGIST ROUTES (Protected by 'psychologist' guard)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:psychologist'])->group(function () {
    Route::get('/psydashboard', function () {
        return view('psy.dashboard');
    })->name('psydashboard');

    Route::get('/slots', function () {
        return view('psy.slots');
    });

    Route::get('/bookings', function () {
        return view('psy.bookings');
    });

    Route::get('/psychats', function () {
        return view('psy.chat');
    })->name('psychologist.chats');

    Route::get('/psychologist/chat/{sessionId}', function ($sessionId) {
        return view('psy.chat-room', ['sessionId' => $sessionId]);
    })->name('psychologist.chat.room');
});