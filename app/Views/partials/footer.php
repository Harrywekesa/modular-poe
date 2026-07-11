</main>

<style>
    footer#contact-us {
        background: linear-gradient(to right, #090d16 0%, #1b3b8f 100%) !important;
        border-top: none !important;
        color: rgba(255,255,255,0.85) !important;
    }
    footer#contact-us h4 {
        color: white !important;
    }
    footer#contact-us h4 i {
        color: white !important;
    }
    footer#contact-us p {
        color: rgba(255,255,255,0.8) !important;
    }
    footer#contact-us a {
        color: rgba(255,255,255,0.8) !important;
    }
    footer#contact-us a:hover {
        color: white !important;
    }
    footer#contact-us li {
        color: rgba(255,255,255,0.8) !important;
    }
    footer#contact-us li i {
        color: white !important;
    }
    footer#contact-us div {
        color: rgba(255,255,255,0.8) !important;
    }
    footer#contact-us div span {
        color: rgba(255,255,255,0.8) !important;
    }
</style>

<?php
// Ensure system settings are loaded
if (!isset($systemSettings)) {
    $instModelFooter = new \App\Models\InstitutionModel();
    $systemSettings = $instModelFooter->getInstitutionDetails();
}
$aboutText = !empty($systemSettings['about_text']) ? $systemSettings['about_text'] : 'Streamlined digital portfolio management and competency assessment framework for modern TVET institutions transitioning to CBET.';
$twitterUrl = !empty($systemSettings['twitter_url']) ? $systemSettings['twitter_url'] : '#';
$githubUrl = !empty($systemSettings['github_url']) ? $systemSettings['github_url'] : '#';
$websiteUrl = !empty($systemSettings['website_url']) ? $systemSettings['website_url'] : '#';
$contactAddress = !empty($systemSettings['address']) ? $systemSettings['address'] : "Main Campus, Vocational Block\nNairobi, Kenya";
$contactPhone = !empty($systemSettings['contact_phone']) ? $systemSettings['contact_phone'] : '+254 700 000 000';
$contactEmail = !empty($systemSettings['contact_email']) ? $systemSettings['contact_email'] : 'support@poepoint.edu';
?>

<footer id="contact-us" style="background: var(--bg-sidebar); color: #94a3b8; padding: 60px 0 30px 0; margin-top: auto; border-top: 1px solid rgba(255,255,255,0.05); width: 100%; font-size: 0.9rem;">
    <div class="container" style="padding-top: 0; padding-bottom: 0;">
        <!-- Footer Columns Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 40px; margin-bottom: 40px;">
            <!-- Column 1: Brand Info -->
            <div>
                <h4 style="color: white; font-size: 1.15rem; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
                    <i data-feather="box" style="color: var(--primary); width: 20px; height: 20px;"></i>
                    <?= htmlspecialchars($systemName ?? 'CBET POE') ?>
                </h4>
                <p style="color: #64748b; line-height: 1.6; margin-bottom: 20px;">
                    <?= htmlspecialchars($aboutText) ?>
                </p>
                <div style="display: flex; gap: 12px;">
                    <a href="<?= htmlspecialchars($twitterUrl) ?>" target="_blank" style="width: 36px; height: 36px; background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #94a3b8; transition: all 0.2s;" onmouseover="this.style.background='var(--primary)'; this.style.color='white'" onmouseout="this.style.background='rgba(255,255,255,0.03)'; this.style.color='#94a3b8'"><i data-feather="twitter" style="width: 16px;"></i></a>
                    <a href="<?= htmlspecialchars($githubUrl) ?>" target="_blank" style="width: 36px; height: 36px; background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #94a3b8; transition: all 0.2s;" onmouseover="this.style.background='var(--primary)'; this.style.color='white'" onmouseout="this.style.background='rgba(255,255,255,0.03)'; this.style.color='#94a3b8'"><i data-feather="github" style="width: 16px;"></i></a>
                    <a href="<?= htmlspecialchars($websiteUrl) ?>" target="_blank" style="width: 36px; height: 36px; background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #94a3b8; transition: all 0.2s;" onmouseover="this.style.background='var(--primary)'; this.style.color='white'" onmouseout="this.style.background='rgba(255,255,255,0.03)'; this.style.color='#94a3b8'"><i data-feather="chrome" style="width: 16px;"></i></a>
                </div>
            </div>

            <!-- Column 2: Platform Links -->
            <div>
                <h4 style="color: white; font-size: 1rem; font-weight: 600; margin-bottom: 20px;">Platform Links</h4>
                <ul style="list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 12px;">
                    <li><a href="<?= APP_URL ?>/" style="color: #64748b; text-decoration: none; transition: color 0.2s;" onmouseover="this.style.color='white'" onmouseout="this.style.color='#64748b'">Home Directory</a></li>
                    <li><a href="<?= APP_URL ?>/#cbet-framework" style="color: #64748b; text-decoration: none; transition: color 0.2s;" onmouseover="this.style.color='white'" onmouseout="this.style.color='#64748b'">CBET Framework</a></li>
                    <li><a href="<?= APP_URL ?>/login" style="color: #64748b; text-decoration: none; transition: color 0.2s;" onmouseover="this.style.color='white'" onmouseout="this.style.color='#64748b'">Portal Login</a></li>
                </ul>
            </div>

            <!-- Column 3: Academic Tracks -->
            <div>
                <h4 style="color: white; font-size: 1rem; font-weight: 600; margin-bottom: 20px;">TVET Programs</h4>
                <ul style="list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 12px;">
                    <li style="color: #64748b;">Information Communication Tech</li>
                    <li style="color: #64748b;">Electrical & Electronics Engineering</li>
                    <li style="color: #64748b;">Social Work & Community Development</li>
                    <li style="color: #64748b;">Business & Entrepreneurship</li>
                </ul>
            </div>

            <!-- Column 4: Contact Info -->
            <div>
                <h4 style="color: white; font-size: 1rem; font-weight: 600; margin-bottom: 20px;">Contact & Support</h4>
                <ul style="list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 15px;">
                    <li style="display: flex; gap: 10px; color: #64748b; align-items: flex-start;">
                        <i data-feather="map-pin" style="width: 16px; height: 16px; margin-top: 3px; color: var(--primary);"></i>
                        <span><?= nl2br(htmlspecialchars($contactAddress)) ?></span>
                    </li>
                    <li style="display: flex; gap: 10px; color: #64748b; align-items: center;">
                        <i data-feather="phone" style="width: 16px; height: 16px; color: var(--primary);"></i>
                        <span><?= htmlspecialchars($contactPhone) ?></span>
                    </li>
                    <li style="display: flex; gap: 10px; color: #64748b; align-items: center;">
                        <i data-feather="mail" style="width: 16px; height: 16px; color: var(--primary);"></i>
                        <span><?= htmlspecialchars($contactEmail) ?></span>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Bottom Bar -->
        <div style="border-top: 1px solid rgba(255,255,255,0.05); padding-top: 25px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; font-size: 0.85rem; color: #64748b;">
            <div style="font-weight: 500;">
                &copy; <?= date('Y') ?> <?= htmlspecialchars($systemName ?? 'CBET POE System') ?>. All rights reserved.
            </div>
            <div style="display: flex; gap: 20px;">
                <span>Compliance Audited</span>
                <span>Enterprise Grade</span>
            </div>
        </div>
    </div>
</footer>

<?php if (isset($_SESSION['user_id'])): ?>
    <!-- Session Inactivity Warning Toast -->
    <div id="session-warning-toast" style="display: none; position: fixed; bottom: 20px; right: 20px; z-index: 9999; background: #fffbeb; border: 1px solid #fef3c7; border-left: 5px solid #f59e0b; padding: 20px 24px; border-radius: 12px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); min-width: 360px; max-width: 420px; animation: slideIn 0.3s ease-out; font-family: 'Inter', sans-serif;">
        <div style="display: flex; align-items: flex-start; gap: 12px; margin-bottom: 12px;">
            <div style="background: #fef3c7; padding: 6px; border-radius: 50%; color: #d97706; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <i data-feather="clock" style="width: 20px; height: 20px;"></i>
            </div>
            <div style="flex: 1;">
                <h5 style="margin: 0 0 4px 0; color: #78350f; font-size: 0.95rem; font-weight: 600;">Inactivity Warning</h5>
                <p style="margin: 0; color: #92400e; font-size: 0.85rem; line-height: 1.4;">
                    Your session will expire in <strong id="session-warning-countdown">5:00</strong> due to inactivity.
                </p>
            </div>
            <button onclick="dismissSessionWarning()" style="background: none; border: none; font-size: 1.2rem; cursor: pointer; color: #d97706; line-height: 1; padding: 0;">&times;</button>
        </div>
        <div style="display: flex; justify-content: flex-end; gap: 10px;">
            <a href="<?= APP_URL ?>/logout" style="padding: 6px 12px; font-size: 0.8rem; font-weight: 500; color: #92400e; text-decoration: none; border-radius: 6px; transition: background 0.2s;" onmouseover="this.style.background='#fde68a'" onmouseout="this.style.background='transparent'">Log Out Now</a>
            <button onclick="pingSession()" style="background: #d97706; color: white; border: none; padding: 6px 14px; font-size: 0.8rem; font-weight: 600; border-radius: 6px; cursor: pointer; transition: background 0.2s; display: flex; align-items: center; gap: 4px;" onmouseover="this.style.background='#b45309'" onmouseout="this.style.background='#d97706'">
                <span>Keep Working</span>
            </button>
        </div>
    </div>

    <script>
    document.addEventListener("DOMContentLoaded", function() {
        const SESSION_TIMEOUT = <?= defined('SESSION_TIMEOUT') ? SESSION_TIMEOUT : 3600 ?> * 1000;
        const WARNING_TIME = SESSION_TIMEOUT > 600 * 1000 ? 300 * 1000 : Math.floor(SESSION_TIMEOUT * 0.1);
        const PING_INTERVAL = SESSION_TIMEOUT > 600 * 1000 ? 600 * 1000 : Math.floor(SESSION_TIMEOUT * 0.5);

        let lastActivityTime = Date.now();
        let warningShown = false;
        let countdownTimer = null;
        let lastPingTime = Date.now();

        function resetActivity() {
            lastActivityTime = Date.now();
            if (warningShown) {
                pingSession();
            }
        }

        ['mousedown', 'mousemove', 'keydown', 'scroll', 'touchstart'].forEach(eventName => {
            document.addEventListener(eventName, resetActivity, { passive: true });
        });

        const checkInterval = setInterval(function() {
            const timeIdle = Date.now() - lastActivityTime;

            if (timeIdle >= (SESSION_TIMEOUT - WARNING_TIME)) {
                if (!warningShown) {
                    showSessionWarning(SESSION_TIMEOUT - timeIdle);
                }
            } else {
                if (warningShown) {
                    hideSessionWarning();
                }
            }

            if (timeIdle >= SESSION_TIMEOUT) {
                clearInterval(checkInterval);
                window.location.href = "<?= APP_URL ?>/logout";
            }
        }, 1000);

        setInterval(function() {
            const timeIdle = Date.now() - lastActivityTime;
            const timeSinceLastPing = Date.now() - lastPingTime;
            if (timeIdle < PING_INTERVAL && timeSinceLastPing >= PING_INTERVAL) {
                lastPingTime = Date.now();
                fetch("<?= APP_URL ?>/session-ping")
                    .then(res => res.json())
                    .then(data => {
                        console.log("[Session] Silent heartbeat ping successful");
                    })
                    .catch(err => console.error("[Session] Silent heartbeat failed:", err));
            }
        }, 10000);

        function showSessionWarning(remainingTimeMs) {
            warningShown = true;
            const toast = document.getElementById('session-warning-toast');
            if (toast) {
                toast.style.display = 'block';
                if (typeof feather !== 'undefined') {
                    feather.replace();
                }
            }

            let secondsLeft = Math.floor(remainingTimeMs / 1000);
            updateCountdown(secondsLeft);

            if (countdownTimer) clearInterval(countdownTimer);
            countdownTimer = setInterval(function() {
                secondsLeft--;
                if (secondsLeft <= 0) {
                    clearInterval(countdownTimer);
                    window.location.href = "<?= APP_URL ?>/logout";
                } else {
                    updateCountdown(secondsLeft);
                }
            }, 1000);
        }

        function updateCountdown(totalSeconds) {
            const minutes = Math.floor(totalSeconds / 60);
            const seconds = totalSeconds % 60;
            const displayStr = `${minutes}:${seconds < 10 ? '0' : ''}${seconds}`;
            const countdownEl = document.getElementById('session-warning-countdown');
            if (countdownEl) {
                countdownEl.textContent = displayStr;
            }
        }

        function hideSessionWarning() {
            warningShown = false;
            const toast = document.getElementById('session-warning-toast');
            if (toast) {
                toast.style.display = 'none';
            }
            if (countdownTimer) {
                clearInterval(countdownTimer);
                countdownTimer = null;
            }
        }

        window.pingSession = function() {
            fetch("<?= APP_URL ?>/session-ping")
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        lastActivityTime = Date.now();
                        lastPingTime = Date.now();
                        hideSessionWarning();
                        console.log("[Session] Session extended successfully via keep working");
                    }
                })
                .catch(err => console.error("[Session] Failed to extend session:", err));
        };

        window.dismissSessionWarning = function() {
            hideSessionWarning();
        };
    });
    </script>
    </div> <!-- Close main-content -->
    </div> <!-- Close app-layout -->
<?php endif; ?>
<script>
    function searchTable(inputId, tableId) {
        var input, filter, table, tr, td, i;
        input = document.getElementById(inputId);
        filter = input.value.toUpperCase();
        table = document.getElementById(tableId);

        if(!table) return;

        var tbody = table.getElementsByTagName("tbody")[0];
        if (!tbody) tbody = table;

        tr = tbody.getElementsByTagName("tr");

        for (i = 0; i < tr.length; i++) {
            var rowContent = tr[i].textContent || tr[i].innerText;
            if (rowContent.toUpperCase().indexOf(filter) > -1) {
                tr[i].style.display = "";
            } else {
                tr[i].style.display = "none";
            }
        }
    }

    function searchList(inputId, listId) {
        var input, filter, ul, li, i;
        input = document.getElementById(inputId);
        filter = input.value.toUpperCase();
        ul = document.getElementById(listId);
        
        if(!ul) return;
        li = ul.getElementsByTagName("li");

        for (i = 0; i < li.length; i++) {
            var txt = li[i].textContent || li[i].innerText;
            if (txt.toUpperCase().indexOf(filter) > -1) {
                li[i].style.display = "";
            } else {
                li[i].style.display = "none";
            }
        }
    }

    document.addEventListener("DOMContentLoaded", function() {
        if (typeof feather !== 'undefined') {
            feather.replace();
        }
        
        const toast = document.getElementById('toast');
        if (toast) {
            setTimeout(function() {
                toast.style.opacity = '0';
                toast.style.transition = 'opacity 0.5s ease';
                setTimeout(() => toast.remove(), 500);
            }, 6000);
        }
    });
</script>
</body>

</html>
