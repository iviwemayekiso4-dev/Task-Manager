<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🔒 Secure Multi-User Task Manager</title>
    <style>
        :root {
            --bg-main: #2c1d11;       
            --card-main: #3d2b1f;    
            --primary: #c68642;        
            --primary-hover: #b07231;  
            --text-white: #fdfaf7;     
            --text-dark: #b5a499;      
            --border-color: #523b2c;   
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: system-ui, -apple-system, sans-serif; }
        body { background-color: var(--bg-main); color: var(--text-white); min-height: 100vh; display: flex; justify-content: center; align-items: center; padding: 20px; }
        .card { background-color: var(--card-main); padding: 32px; border-radius: 16px; border: 1px solid var(--border-color); width: 100%; max-width: 480px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.6); }
        .hidden { display: none !important; }
        h2 { font-size: 1.75rem; margin-bottom: 24px; text-align: center; color: var(--text-white); }
        .form-field { margin-bottom: 16px; display: flex; flex-direction: column; gap: 6px; }
        label { font-size: 0.85rem; color: var(--text-dark); }
        input { padding: 12px; border-radius: 8px; border: 1px solid var(--border-color); background-color: #21140a; color: white; font-size: 1rem; outline: none; }
        input:focus { border-color: var(--primary); }
        button { padding: 12px; border-radius: 8px; border: none; background-color: var(--primary); color: #21140a; font-size: 1rem; font-weight: 700; cursor: pointer; transition: background 0.2s, color 0.2s; }
        button:hover { background-color: var(--primary-hover); color: white; }
        .switch-mode { font-size: 0.9rem; text-align: center; margin-top: 16px; color: var(--text-dark); }
        .switch-mode span { color: var(--primary); cursor: pointer; text-decoration: underline; }
        .dash-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; border-bottom: 1px solid var(--border-color); padding-bottom: 16px; }
        .user-email { font-size: 0.85rem; color: var(--text-dark); }
        .logout-btn { padding: 6px 12px; background-color: #b94a4a; font-size: 0.85rem; color: white; }
        .logout-btn:hover { background-color: #963535; }
        .input-row { display: flex; gap: 8px; margin-bottom: 20px; }
        .input-row input { flex: 1; }
        .todo-list { list-style: none; display: flex; flex-direction: column; gap: 10px; }
        .todo-item { display: flex; justify-content: space-between; align-items: center; padding: 12px; background-color: #21140a; border: 1px solid var(--border-color); border-radius: 8px; }
        .todo-item.completed span { text-decoration: line-through; color: var(--text-dark); }
        .item-actions button { padding: 6px 10px; font-size: 0.85rem; margin-left: 4px; color: white; border-radius: 4px; }
        .btn-complete { background-color: #2e7d32; }
        .btn-complete:hover { background-color: #1b5e20; }
        .btn-delete { background-color: #b94a4a; }
        .btn-delete:hover { background-color: #963535; }
    </style>
</head>
<body>

    <div id="authCard" class="card">
        <h2 id="authTitle">Sign In</h2>
        <div class="form-field">
            <label>Email Address</label>
            <input type="email" id="authEmail" placeholder="you@example.com">
        </div>
        <div class="form-field">
            <label>Password</label>
            <input type="password" id="authPassword" placeholder="••••••••">
        </div>
        <button id="authSubmitBtn" style="width: 100%;">Log In</button>
        <p class="switch-mode" id="toggleAuthMode">Don't have an account? <span>Sign Up</span></p>
    </div>

    <div id="dashboardCard" class="card hidden">
        <div class="dash-header">
            <div>
                <h3>My Tasks</h3>
                <div class="user-email" id="userEmailDisplay"></div>
            </div>
            <button class="logout-btn" id="logoutBtn">Logout</button>
        </div>
        <div class="input-row">
            <input type="text" id="todoInput" placeholder="Add a new task...">
            <button id="addTodoBtn">Add</button>
        </div>
        <ul class="todo-list" id="todoList"></ul>
    </div>

    <script>
        let isSignUpMode = false;

        async function apiRequest(url, data = {}) {
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
                
                const text = await res.text();
                try {
                    return JSON.parse(text);
                } catch(e) {
                    console.error("Server raw response:", text);
                    alert("Server sent unexpected HTML response. Check your console logs.");
                    return { success: false, message: "Invalid JSON response" };
                }
            } catch (error) {
                alert("Network error: Could not reach the server logic files.");
                return { success: false, message: error.message };
            }
        }

        async function checkSession() {
            const res = await fetch('actions.php?action=check_session').then(r => r.json());
            if (res.logged_in) {
                showDashboard(res.email);
            }
        }

        function showDashboard(email) {
            document.getElementById('userEmailDisplay').textContent = email;
            document.getElementById('authCard').classList.add('hidden');
            document.getElementById('dashboardCard').classList.remove('hidden');
            fetchTasks();
        }

        document.getElementById('authSubmitBtn').addEventListener('click', async () => {
            const email = document.getElementById('authEmail').value.trim();
            const password = document.getElementById('authPassword').value;
            const endpoint = isSignUpMode ? 'actions.php?action=register' : 'actions.php?action=login';
            
            const res = await apiRequest(endpoint, { email, password });
            if (res.success) {
                if (isSignUpMode) {
                    alert(res.message);
                    document.getElementById('toggleAuthMode').click(); 
                } else {
                    showDashboard(res.user.email);
                }
            } else {
                alert(res.message);
            }
        });

        document.getElementById('toggleAuthMode').addEventListener('click', () => {
            isSignUpMode = !isSignUpMode;
            document.getElementById('authTitle').textContent = isSignUpMode ? "Create Account" : "Sign In";
            document.getElementById('authSubmitBtn').textContent = isSignUpMode ? "Sign Up" : "Log In";
            document.getElementById('toggleAuthMode').innerHTML = isSignUpMode ? "Already have an account? <span>Log In</span>" : "Don't have an account? <span>Sign Up</span>";
        });

        document.getElementById('logoutBtn').addEventListener('click', async () => {
            await fetch('actions.php?action=logout');
            location.reload();
        });

        async function fetchTasks() {
            const res = await fetch('actions.php?action=get_tasks').then(r => r.json());
            const list = document.getElementById('todoList');
            list.innerHTML = '';
            if (res.success && res.tasks) {
                res.tasks.forEach(task => {
                    const li = document.createElement('li');
                    li.className = `todo-item ${task.is_completed ? 'completed' : ''}`;
                    li.innerHTML = `
                        <span>${task.title}</span>
                        <div class="item-actions">
                            <button class="btn-complete" onclick="toggleTask(${task.id})">✓</button>
                            <button class="btn-delete" onclick="deleteTask(${task.id})">✕</button>
                        </div>
                    `;
                    list.appendChild(li);
                });
            } else if (res.message) {
                alert(res.message);
            }
        }

        document.getElementById('addTodoBtn').addEventListener('click', async () => {
            const input = document.getElementById('todoInput');
            const title = input.value.trim();
            if (!title) return;
            
            const res = await apiRequest('actions.php?action=add_task', { title });
            if(res.success) {
                input.value = '';
                fetchTasks();
            } else {
                alert(res.message);
            }
        });

        window.toggleTask = async (id) => {
            await apiRequest('actions.php?action=toggle_task', { id });
            fetchTasks();
        };

        window.deleteTask = async (id) => {
            await apiRequest('actions.php?action=delete_task', { id });
            fetchTasks();
        };

        checkSession();
    </script>
</body>
</html>