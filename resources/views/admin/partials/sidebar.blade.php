<!-- resources/views/admin/partials/sidebar.blade.php -->
<ul class="nav flex-column">
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" 
           href="{{ route('admin.dashboard') }}">
            <i class="bi bi-grid-1x2-fill"></i> Dashboard
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.students*') ? 'active' : '' }}" 
           href="{{ route('admin.students') }}">
            <i class="bi bi-people-fill"></i> Students
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.teachers*') ? 'active' : '' }}" 
           href="{{ route('admin.teachers') }}">
            <i class="bi bi-person-badge-fill"></i> Teachers
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.classes*') ? 'active' : '' }}" 
           href="{{ route('admin.classes') }}">
            <i class="bi bi-building-fill"></i> Classes
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.subjects*') ? 'active' : '' }}" 
           href="{{ route('admin.subjects') }}">
            <i class="bi bi-book-fill"></i> Subjects
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.questions*') ? 'active' : '' }}" 
           href="{{ route('admin.questions') }}">
            <i class="bi bi-question-circle-fill"></i> Question Bank
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.exams*') ? 'active' : '' }}" 
           href="{{ route('admin.exams') }}">
            <i class="bi bi-file-text-fill"></i> Tests & Exams
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.scores*') ? 'active' : '' }}" 
           href="{{ route('admin.scores') }}">
            <i class="bi bi-clipboard-check-fill"></i> Student Scores
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.report-cards*') ? 'active' : '' }}" 
           href="{{ route('admin.report-cards.index') }}">
            <i class="bi bi-file-earmark-text-fill"></i> Report Cards
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.score-sheet*') ? 'active' : '' }}" 
        href="{{ route('admin.score-sheet.index') }}">
            <i class="bi bi-table"></i> Score Sheet
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.settings*') ? 'active' : '' }}" 
        href="{{ route('admin.settings') }}">
            <i class="bi bi-gear-fill"></i> System Settings
        </a>
   </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.grading*') ? 'active' : '' }}" 
        href="{{ route('admin.grading.index') }}">
            <i class="bi bi-award-fill"></i> Grading System
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('profile.password*') ? 'active' : '' }}" 
        href="{{ route('profile.password') }}">
            <i class="bi bi-shield-lock-fill"></i> Change Password
        </a>
    </li>
    
</ul>