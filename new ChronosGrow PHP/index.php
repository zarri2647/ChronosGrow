<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>ChronosGrow</title>
    <link rel="shortcut icon" href="icon.png" type="image/x-icon" />
    <link rel="stylesheet" href="../css/style.css" type="text/css" media="all" />
    <link rel="stylesheet" href="../css/style2.css" type="text/css" media="all" />
  </head>
  <body>
    <section id="auth" class="card auth">
      <div class="brand"> <img src="../img/icon.png" />ChronosGrow</div>
      <h1 id="authTitle">Log in</h1>
      <p class="muted" id="authHint">Welcome back.</p>
      <div id="error" class="alert hidden"></div>
      <form id="authForm">
        <label>Username</label
        ><input
          id="username"
          required
          minlength="3"
          maxlength="30"
          autocomplete="username"
        /><label>Password</label
        ><input
          id="password"
          type="password"
          required
          minlength="8"
          autocomplete="current-password"
        /><button class="primary full" id="submitAuth">Log in</button>
      </form>
      <p>
        <span id="switchLabel">New here?</span>
        <button class="link" id="switchMode" type="button">
          Create account
        </button>
      </p>
    </section>
    <main id="app" class="card hidden">
      <header class="top">
        <div>
          <div class="brand"><img src="../img/icon.png"/><div class="text-brand">ChronosGrow</div></div>
          <p class="muted">Welcome, <b id="who"></b></p>
        </div>
        <div>
          <button id="logout">Log out</button>
        </div>
      </header>
      
      
      <section id="timerPanel" class="panel">
        <p class="small">YOUR FOCUS SPACE</p>
        <div class="tabs">
          <button data-mode="work" class="active">Focus</button
          ><button data-mode="short_break">Short break</button
          ><button data-mode="long_break">Long break</button>
          <button data-mode="custom">custom</button>
        </div>
        <div id="clock">25:00</div>
        <div
          class="progress-wrap"
          role="progressbar"
          aria-label="Timer progress"
          aria-valuemin="0"
          aria-valuemax="100"
          aria-valuenow="0"
          id="progressTrack"
        >
          <div class="progress-bar" id="progressBar"></div>
        </div>
        <p id="progressText" class="small">0% completed</p>
        <div class="custom">
          <label for="customMinutes"
            >Custom duration (1–180 min)<input
              id="customMinutes"
              type="number"
              min="1"
              max="180"
              step="1"
              value="25" /></label
          ><button id="applyCustom" type="button">Apply duration</button>
        </div>
        <p id="status" class="muted">Ready when you are.</p>
        <div class="controls">
          <button class="primary" id="start">Start</button
          ><button id="pause">Pause</button><button id="reset">Reset</button>
        </div>
        <p id="message" class="small"></p>
        <p class="small">
          Timer state is saved in this browser and can resume after reopening
          it.
        </p>
      </section>
      
      
          <div class="task-list" id="taskList">
            <div class="section full-width-section">
              
              
      <section id="stats" class="stats">
          <h2>Task Organizer</h2>
          <input
            type="text"
            id="taskInput"
            placeholder="Enter task name (e.g., Read Research Chapter 1)..."
          />
          <input type="date" id="dateInput" />
          <button onclick="addTask()" style="width: 100%">Add Task</button>

          <ul id="taskList"></ul>
            </div>
          </div>  
          </section>
      
      <section id="stats" class="stats">
        <div class="stat">
          <span>Total focus time</span><strong id="total">0m</strong>
        </div>
        <div class="stat">
          <span>Today's focus</span><strong id="today">0m</strong>
        </div>
        <div class="stat">
          <span>Sessions</span><strong id="count">0</strong>
        </div>
      </section>
            
            
            
      <section id="recent">
        <div class="head">
          <h3>Recent sessions</h3>
          <button class="link" id="allHistory">View all</button>
        </div>
        <div id="recentList"></div>
      </section>
            
            
      <section id="history" class="hidden">
        <div class="head">
          <h3>Study history</h3>
          <button id="back">Back to timer</button>
        </div>
        <div id="historyList"></div>
      </section>
            
            
    </main>
      
    <div id="dev_tool">
      <h3>Dev tools</h3>
      <p class="small">this is for Local testing only</p>
      <button id="devReset" type="button" onclick="reset()">Reset all local accounts &amp; data</button>
      <button id="readdata" type="button" onclick="read()">Read all local accounts &amp; data</button>
      <div>
        <h1 id="read_database">hello</h1>
      </div>
      <button id="devAdd" type="button" class="primary">Add fake history</button>
    
    </div>
    <script src="../Js/script.js">
    </script>
    <script src="../Js/dev_tools.js">
    </script>
  </body>
</html>
