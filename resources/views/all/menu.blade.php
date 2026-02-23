       <div id="app">
            <div id="sidebar">
                <div class="sidebar-wrapper active">
        <div class="sidebar-header position-relative">
            <div class="d-flex justify-content-between align-items-center">
                <div class="logo">
                    <a href="/home" class="font-bold" style="font-size: 20px;">
                        <img src="<?= asset('storage/' . $system->systemlogo) ?>" 
                         style="width: 40px; height: 40px;">
                    <?= $system->systemname ?></a>
                </div>
                <div class="theme-toggle d-flex gap-2  align-items-center mt-2">
                    <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" aria-hidden="true"
                        role="img" class="iconify iconify--system-uicons" width="20" height="20"
                        preserveAspectRatio="xMidYMid meet" viewBox="0 0 21 21">
                        <g fill="none" fill-rule="evenodd" stroke="currentColor" stroke-linecap="round"
                            stroke-linejoin="round">
                            <path
                                d="M10.5 14.5c2.219 0 4-1.763 4-3.982a4.003 4.003 0 0 0-4-4.018c-2.219 0-4 1.781-4 4c0 2.219 1.781 4 4 4zM4.136 4.136L5.55 5.55m9.9 9.9l1.414 1.414M1.5 10.5h2m14 0h2M4.135 16.863L5.55 15.45m9.899-9.9l1.414-1.415M10.5 19.5v-2m0-14v-2"
                                opacity=".3"></path>
                            <g transform="translate(-210 -1)">
                                <path d="M220.5 2.5v2m6.5.5l-1.5 1.5"></path>
                                <circle cx="220.5" cy="11.5" r="4"></circle>
                                <path d="m214 5l1.5 1.5m5 14v-2m6.5-.5l-1.5-1.5M214 18l1.5-1.5m-4-5h2m14 0h2"></path>
                            </g>
                        </g>
                    </svg>
                    <div class="form-check form-switch fs-6">
                        <input class="form-check-input  me-0" type="checkbox" id="toggle-dark" style="cursor: pointer">
                        <label class="form-check-label"></label>
                    </div>
                    <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" aria-hidden="true"
                        role="img" class="iconify iconify--mdi" width="20" height="20" preserveAspectRatio="xMidYMid meet"
                        viewBox="0 0 24 24">
                        <path fill="currentColor"
                            d="m17.75 4.09l-2.53 1.94l.91 3.06l-2.63-1.81l-2.63 1.81l.91-3.06l-2.53-1.94L12.44 4l1.06-3l1.06 3l3.19.09m3.5 6.91l-1.64 1.25l.59 1.98l-1.7-1.17l-1.7 1.17l.59-1.98L15.75 11l2.06-.05L18.5 9l.69 1.95l2.06.05m-2.28 4.95c.83-.08 1.72 1.1 1.19 1.85c-.32.45-.66.87-1.08 1.27C15.17 23 8.84 23 4.94 19.07c-3.91-3.9-3.91-10.24 0-14.14c.4-.4.82-.76 1.27-1.08c.75-.53 1.93.36 1.85 1.19c-.27 2.86.69 5.83 2.89 8.02a9.96 9.96 0 0 0 8.02 2.89m-1.64 2.02a12.08 12.08 0 0 1-7.8-3.47c-2.17-2.19-3.33-5-3.49-7.82c-2.81 3.14-2.7 7.96.31 10.98c3.02 3.01 7.84 3.12 10.98.31Z">
                        </path>
                    </svg>
                </div>
            </div>
        </div>
        <?php
            use Illuminate\Support\Facades\DB;
            use Illuminate\Support\Facades\Schema;

            $userId = session('userid');
            $levelId = session('levelid');
            $roleId = session('roleid');
            $isLoggedIn = $userId && $userId > 0;

            $granted = [];

            if ($isLoggedIn && Schema::hasTable('permission')) {
                if ($roleId) {
                    $rows = DB::table('permission')
                        ->where('subject_type', 'role')
                        ->where('subject_id', $roleId)
                        ->get();

                    foreach ($rows as $row) {
                        $granted[$row->menu_key] = true;
                    }
                }

                if ($levelId) {
                    $rows = DB::table('permission')
                        ->where('subject_type', 'level')
                        ->where('subject_id', $levelId)
                        ->get();

                    foreach ($rows as $row) {
                        $granted[$row->menu_key] = true;
                    }
                }
            }
        ?>

        <div class="sidebar-menu">
            <ul class="menu">
                <li class="sidebar-title">Menu</li>
                
                <li
                    class="sidebar-item ">
                    <a href="/home" class='sidebar-link'>
                        <i class="bi bi-grid-fill"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                
                <?php if ($isLoggedIn && isset($granted['events'])) { ?>
                <li
                    class="sidebar-item ">
                    <a href="/events" class='sidebar-link'>
                        <i class="bi bi-stack"></i>
                        <span>Events</span>
                    </a>
                </li>   
                <?php } ?>
                
                <?php if ($isLoggedIn && isset($granted['bloodstock'])) { ?>
                <li class="sidebar-item">
                    <a href="/bloodstock" class='sidebar-link'>
                        <i class="bi bi-droplet-fill"></i>
                        <span>Blood Stock</span>
                    </a>
                </li>
                <?php } ?>

                <?php if ($isLoggedIn && isset($granted['scanner'])) { ?>
                <li class="sidebar-item">
                    <a href="/staff/scan" class='sidebar-link'>
                        <i class="bi bi-qr-code-scan"></i>
                        <span>Scanner</span>
                    </a>
                </li>
                <?php } ?>

                <?php if ($isLoggedIn && isset($granted['bloodverification'])) { ?>
                <li class="sidebar-item">
                    <a href="/staff/blood" class='sidebar-link'>
                        <i class="bi bi-qr-code-scan"></i>
                        <span>Blood Verification</span>
                    </a>
                </li>
                <?php } ?>
                
                <?php if ($isLoggedIn && isset($granted['history'])) { ?>
                <li class="sidebar-item  has-sub">
                    <a href="#" class='sidebar-link'>
                        <i class="bi bi-clock-history"></i>
                        <span>History</span>
                    </a>
                    
                    <ul class="submenu ">
                        <li class="submenu-item  ">
                            <a href="/history/donate" class="submenu-link">Donate History</a>
                        </li>

                        <li class="submenu-item  ">
                            <a href="/history/receive" class="submenu-link">Receive History</a>
                        </li>
                    </ul>
                </li>
                <?php } ?>

                <?php if ($isLoggedIn && isset($granted['sponsorship'])) { ?>
                <li class="sidebar-item">
                    <a href="/sponsorship" class='sidebar-link'>
                        <i class="bi bi-gift-fill"></i>
                        <span>Sponsorship</span>
                    </a>
                </li>
                <?php } ?>

                <?php if ($isLoggedIn && isset($granted['data'])) { ?>
                <li
                    class="sidebar-item has-sub">
                    <a href="#" class='sidebar-link'>
                        <i class="bi bi-pen-fill"></i>
                        <span>Data</span>
                    </a>

                    <ul class="submenu ">
                        <li class="submenu-item  ">
                            <a href="/manage/userdata" class="submenu-link">User Data</a>
                        </li>

                        <li class="submenu-item  ">
                            <a href="/manage/role" class="submenu-link">Role</a>
                        </li>
                        
                        <li class="submenu-item  ">
                            <a href="/manage/place" class="submenu-link">Place</a>
                        </li>
                    </ul>
                </li>
                <?php } ?>
                
                <?php if ($isLoggedIn && isset($granted['activity'])) { ?>
                <li
                    class="sidebar-item  ">
                    <a href="/activity" class='sidebar-link'>
                        <i class="bi bi-activity"></i>
                        <span>Activity Logs</span>
                    </a>
                </li>
                <?php } ?>
                
                <?php if ($isLoggedIn && isset($granted['reports'])) { ?>
                <li class="sidebar-item ">
                    <a href="/reports" class='sidebar-link'>
                        <i class="bi bi-file-earmark-spreadsheet-fill"></i>
                        <span>Report</span>
                    </a>
                </li>
                <?php } ?>

                <?php if ($isLoggedIn && isset($granted['trash'])) { ?>
                <li
                    class="sidebar-item  ">
                    <a href="/trash" class='sidebar-link'>
                        <i class="bi bi-trash-fill"></i>
                        <span>Trash</span>
                    </a>
                </li>
                <?php } ?>

                <?php if ($isLoggedIn && isset($granted['permission'])) { ?>
                <li
                    class="sidebar-item  ">
                    <a href="/permission" class='sidebar-link'>
                        <i class="bi bi-wrench"></i>
                        <span>Permission Table</span>
                    </a>
                </li>
                <?php } ?>

                <?php if ($isLoggedIn && isset($granted['database'])) { ?>
                <li
                    class="sidebar-item  ">
                    <a href="/database" class='sidebar-link'>
                        <i class="bi bi-database-fill"></i>
                        <span>Database</span>
                    </a>
                </li>
                <?php } ?>

                <?php if ($isLoggedIn && isset($granted['setting'])) { ?>
                <li
                    class="sidebar-item  ">
                    <a href="/setting" class='sidebar-link'>
                        <i class="bi bi-gear-fill"></i>
                        <span>Setting</span>
                    </a>
                </li>
                <?php } ?>
                

                <?php  if ($isLoggedIn) { ?>
                <li class="sidebar-item  has-sub">
                    <a href="#" class='sidebar-link'>
                        <i class="bi bi-person-circle"></i>
                        <span>Account</span>
                    </a>
                    
                    <ul class="submenu ">
                        
                        <li class="submenu-item  ">
                            <a href="/profile" class="submenu-link">Profile</a>
                        </li>
                        
                        <li class="submenu-item  ">
                            <a href="/logout" class="submenu-link">Logout</a>
                        </li>
                    </ul>
                </li>
            <?php } ?>
                
 <!--                <?php  if (!$isLoggedIn) { ?>
                <li
                    class="sidebar-item  ">
                    <a href="/login" class='sidebar-link'>
                        <i class="bi bi-life-preserver"></i>
                        <span>Login</span>
                    </a>
                </li>
            <?php } ?> -->
            </ul>
        </div>
    </div>
    </div>
</div>
