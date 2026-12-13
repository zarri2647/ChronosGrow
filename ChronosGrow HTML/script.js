const UK = "pomo_users_v1",
    DK = "pomo_data_v1",
    CK = "pomo_current_v1",
    D = { work: 1500, short_break: 300, long_break: 900, custom:0 },
    N = {
        work: "Focus",
        short_break: "Short break",
        long_break: "Long break",
        custom: "custom"
    };
let mode = "login",
    uid = null,
    tick = null;
const $ = id => document.getElementById(id);
const read = (k, d) => {
    try {
        return JSON.parse(localStorage.getItem(k)) ?? d;
    } catch {
        return d;
    }
};
const users = () => read(UK, []),
    all = () => read(DK, {});
function data() {
    let a = all();
    if (!a[uid])
        a[uid] = {
            sessions: [],
            timer: {
                mode: "work",
                duration: 1500,
                remaining: 1500,
                running: false,
                endsAt: null
            }
        };
    return a[uid];
}
function save(x) {
    let a = all();
    a[uid] = x;
    localStorage.setItem(DK, JSON.stringify(a));
}
function salt() {
    return [...crypto.getRandomValues(new Uint8Array(16))]
        .map(x => x.toString(16).padStart(2, "0"))
        .join("");
}
async function hash(p, s) {
    if (!crypto.subtle)
        throw Error(
            "Password hashing needs a modern browser opened through localhost (not file://)."
        );
    let b = new Uint8Array(s.match(/../g).map(x => parseInt(x, 16)));
    let k = await crypto.subtle.importKey(
        "raw",
        new TextEncoder().encode(p),
        "PBKDF2",
        false,
        ["deriveBits"]
    );
    let r = await crypto.subtle.deriveBits(
        { name: "PBKDF2", salt: b, iterations: 150000, hash: "SHA-256" },
        k,
        256
    );
    return [...new Uint8Array(r)]
        .map(x => x.toString(16).padStart(2, "0"))
        .join("");
}
function err(t) {
    $("error").textContent = t;
    $("error").classList.remove("hidden");
}
function setMode(m) {
    mode = m;
    $("authTitle").textContent = m === "login" ? "Log in" : "Create account";
    $("authHint").textContent =
        m === "login"
            ? "Welcome back."
            : "Create an account to save your own timer and records.";
    $("submitAuth").textContent = m === "login" ? "Log in" : "Create account";
    $("switchLabel").textContent =
        m === "login" ? "New here?" : "Already registered?";
    $("switchMode").textContent = m === "login" ? "Create account" : "Log in";
    $("password").autocomplete =
        m === "login" ? "current-password" : "new-password";
    $("error").classList.add("hidden");
}
$("switchMode").onclick = () =>
    setMode(mode === "login" ? "register" : "login");
$("authForm").onsubmit = async e => {
    e.preventDefault();
    $("error").classList.add("hidden");
    let name = $("username").value.trim(),
        pass = $("password").value;
    if (!/^[a-zA-Z0-9_.-]{3,30}$/.test(name))
        return err(
            "Username must be 3–30 letters, numbers, dots, underscores or hyphens."
        );
    if (pass.length < 8) return err("Password must be at least 8 characters.");
    try {
        let list = users(),
            u = list.find(x => x.name.toLowerCase() === name.toLowerCase());
        if (mode === "register") {
            if (u) return err("That username already exists.");
            let s = salt();
            u = {
                id: crypto.randomUUID(),
                name,
                salt: s,
                hash: await hash(pass, s)
            };
            list.push(u);
            localStorage.setItem(UK, JSON.stringify(list));
            let a = all();
            a[u.id] = {
                sessions: [],
                timer: {
                    mode: "work",
                    duration: 1500,
                    remaining: 1500,
                    running: false,
                    endsAt: null
                }
            };
            localStorage.setItem(DK, JSON.stringify(a));
        } else {
            if (!u || (await hash(pass, u.salt)) !== u.hash)
                return err("Incorrect username or password.");
        }
        uid = u.id;
        localStorage.setItem(CK, uid);
        $("password").value = "";
        enter();
    } catch (x) {
        err(x.message || "Could not sign in.");
    }
};
function enter() {
    $("auth").classList.add("hidden");
    $("app").classList.remove("hidden");
    $("who").textContent = users().find(x => x.id === uid)?.name || "";
    render();
    recover();
}
function logout() {
    stop();
    uid = null;
    localStorage.removeItem(CK);
    $("app").classList.add("hidden");
    $("auth").classList.remove("hidden");
    $("password").value = "";
    setMode("login");
}
$("logout").onclick = logout;
function timer() {
    return data().timer;
}
function saveTimer(t) {
    let x = data();
    x.timer = t;
    save(x);
}
function left(t) {
    return t.running && t.endsAt
        ? Math.max(0, Math.ceil((t.endsAt - Date.now()) / 1000))
        : Math.max(0, t.remaining);
}
function stop() {
    if (tick) clearInterval(tick);
    tick = null;
}
function showClock(n) {
    $("clock").textContent =
        String(Math.floor(n / 60)).padStart(2, "0") +
        ":" +
        String(n % 60).padStart(2, "0");
}

function renderTimer() {
    let t = timer(),
        n = left(t),
        pct =
            t.duration > 0
                ? Math.min(
                      100,
                      Math.max(0, ((t.duration - n) / t.duration) * 100)
                  )
                : 0;
    showClock(n);
    $("progressBar").style.width = pct + "%";
    $("progressTrack").setAttribute("aria-valuenow", String(Math.round(pct)));
    $("progressText").textContent = Math.round(pct) + "% completed";
    $("customMinutes").value = Math.round(t.duration / 60);
    document
        .querySelectorAll("[data-mode]")
        .forEach(b => b.classList.toggle("active", b.dataset.mode === t.mode));
    $("status").textContent = t.running
        ? N[t.mode] + " in progress…"
        : n === 0
          ? "Session finished!"
          : "Ready when you are.";
    if (t.running) runTicker();
    else stop();
}
function runTicker() {
    stop();

    tick = setInterval(() => {
        let t = timer();
        let n = left(t);

        let pct =
            t.duration > 0
                ? Math.min(
                      100,
                      Math.max(0, ((t.duration - n) / t.duration) * 100)
                  )
                : 0;

        showClock(n);

        // Update progress bar
        $("progressBar").style.width = pct + "%";
        $("progressTrack").setAttribute(
            "aria-valuenow",
            String(Math.round(pct))
        );
        $("progressText").textContent =
            Math.round(pct) + "% completed";

        if (n <= 0) {
            stop();
            complete();
        }
    }, 1000); // Update every 2 seconds
}

function recover() {
    let t = timer();
    if (t.running && left(t) <= 0) complete();
    else renderTimer();
}


function complete() {
    let x = data(),
        t = x.timer;
    if (!t.running || left(t) > 0) return;
    x.sessions.unshift({
        id: crypto.randomUUID(),
        type: t.mode,
        duration: t.duration,
        at: new Date().toISOString()
    });
    x.timer = {
        mode: t.mode,
        duration: D[t.mode],
        remaining: D[t.mode],
        running: false,
        endsAt: null
    };
    save(x);
    render();
    $("message").textContent = N[t.mode] + " completed and saved.";
}


$("applyCustom").onclick = () => {
    let minutes = Number($("customMinutes").value);
    if (!Number.isInteger(minutes) || minutes < 1 || minutes > 180) {
        $("message").textContent =
            "Enter a whole number from 1 to 180 minutes.";
        return;
    }
    let t = timer();
    if (t.running) {
        $("message").textContent =
            "Pause the timer before changing its duration.";
        return;
    }
    t.duration = minutes * 60;
    t.remaining = t.duration;
    t.endsAt = null;
    saveTimer(t);
    renderTimer();
    $("message").textContent =
        "Custom duration set to " + minutes + " minutes.";
};

$("start").onclick = () => {
    let t = timer();
    if (t.running || left(t) <= 0) return;
    t.remaining = left(t);
    t.endsAt = Date.now() + t.remaining * 1000;
    t.running = true;
    saveTimer(t);
    renderTimer();
    $("message").textContent = "Timer started.";
};
$("pause").onclick = () => {
    let t = timer();
    if (!t.running) return;
    t.remaining = left(t);
    t.running = false;
    t.endsAt = null;
    saveTimer(t);
    renderTimer();
    $("message").textContent = "Timer paused and saved.";
};
$("reset").onclick = () => {
    let t = timer();
    t.running = false;
    t.endsAt = null;
    t.duration = D[t.mode];
    t.remaining = t.duration;
    saveTimer(t);
    renderTimer();
    $("message").textContent = "Timer reset.";
};
document.querySelectorAll("[data-mode]").forEach(
    b =>
        (b.onclick = () => {
            let t = timer();
            if (t.running) {
                $("message").textContent = "Pause before switching modes.";
                return;
            }
            let m = b.dataset.mode;
            saveTimer({
                mode: m,
                duration: D[m],
                remaining: D[m],
                running: false,
                endsAt: null
            });
            renderTimer();
        })
);
function fmt(n) {
    let h = Math.floor(n / 3600),
        m = Math.floor((n % 3600) / 60);
    return h ? h + "h " + m + "m" : m + "m";
}

function row(s) {
    let el = document.createElement("div");
    el.className = "row";
    let l = document.createElement("div"),
        b = document.createElement("b"),
        small = document.createElement("div"),
        r = document.createElement("b");
    b.textContent = N[s.type];
    small.className = "small";
    small.textContent = new Date(s.at).toLocaleString();
    l.append(b, small);
    r.textContent = Math.round(s.duration / 60) + " min";
    el.append(l, r);
    return el;
}

function render() {
    let ss = data().sessions,
        focus = ss.filter(s => s.type === "work"),
        sum = focus.reduce((a, s) => a + s.duration, 0),
        today = new Date().toDateString(),
        day = focus
            .filter(s => new Date(s.at).toDateString() === today)
            .reduce((a, s) => a + s.duration, 0);
    $("total").textContent = fmt(sum);
    $("today").textContent = fmt(day);
    $("count").textContent = ss.length;
    $("recentList").replaceChildren();
    $("historyList").replaceChildren();
    if (!ss.length) {
        $("recentList").textContent = "No completed sessions yet.";
        $("historyList").textContent = "No completed sessions yet.";
    }
    ss.slice(0, 5).forEach(s => $("recentList").append(row(s)));
    ss.forEach(s => $("historyList").append(row(s)));
    renderTimer();
}
function history(v) {
    $("timerPanel").classList.toggle("hidden", v);
    $("stats").classList.toggle("hidden", v);
    $("recent").classList.toggle("hidden", v);
    $("history").classList.toggle("hidden", !v);
}
$("allHistory").onclick = () => history(true);
$("back").onclick = () => history(false);
let saved = localStorage.getItem(CK);
if (saved && users().some(u => u.id === saved)) {
    uid = saved;
    enter();
}
