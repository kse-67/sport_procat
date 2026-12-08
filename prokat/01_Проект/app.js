
const seedData = [
    ['Горные лыжи Atomic', 'Лыжи и сноуборды', 1800, 8],
    ['Горные лыжи Head', 'Лыжи и сноуборды', 1600, 6],
    ['Сноуборд Burton', 'Лыжи и сноуборды', 1900, 5],
    ['Детские лыжи', 'Лыжи и сноуборды', 900, 7],
    ['Шлем защитный', 'Защита', 450, 15],
    ['Защита спины', 'Защита', 500, 8],
    ['Наколенники', 'Защита', 250, 12],
    ['Защитные очки', 'Защита', 350, 10],
    ['Лыжные ботинки', 'Экипировка', 700, 10],
    ['Куртка мембранная', 'Экипировка', 800, 6],
    ['Перчатки утеплённые', 'Экипировка', 200, 20],
    ['Палки лыжные', 'Экипировка', 180, 18],
    ['Горный велосипед', 'Велоспорт', 2200, 5],
    ['Шлем велосипедный', 'Велоспорт', 400, 9],
    ['Набор велофонарей', 'Велоспорт', 150, 12],
    ['Палатка двухместная', 'Туризм', 900, 4],
    ['Спальный мешок', 'Туризм', 450, 10],
    ['Треккинговые палки', 'Туризм', 300, 8],
    ['Сноуборд детский', 'Лыжи и сноуборды', 1100, 4],
    ['Ботинки сноубордические', 'Экипировка', 650, 7]
].map((item, index) => ({
    id: index + 1,
    name: item[0],
    category: item[1],
    price: item[2],
    qty: item[3],
    active: true,
    description: 'Спортивный инвентарь в хорошем техническом состоянии. Перед выдачей проводится осмотр.',
    // Первые 8 товаров получают картинки из папки pic/, остальные остаются пустыми для градиента
    image: index < 8 ? `pic/${index + 1}.jpg` : ''
}));

// Загрузка данных из localStorage (или использование seed-данных при первом запуске)
let items = JSON.parse(localStorage.getItem('rr_items') || 'null') || seedData;
let bookings = JSON.parse(localStorage.getItem('rr_bookings') || '[]');
let session = JSON.parse(localStorage.getItem('rr_user') || 'null');

// Пользователи для авторизации
let users = JSON.parse(localStorage.getItem('rr_users') || JSON.stringify([
    { email: "admin@prokat.local", pass: "Admin123!", role: "admin" },
    { email: "client@prokat.local", pass: "Client123!", role: "customer" }
]));


// ==========================================
// 2. ВСПОМОГАТЕЛЬНЫЕ ФУНКЦИИ
// ==========================================

const $ = selector => document.querySelector(selector);
const esc = str => String(str).replace(/[&<>"']/g, char => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
}[char]));

function save() {
    localStorage.setItem('rr_items', JSON.stringify(items));
    localStorage.setItem('rr_bookings', JSON.stringify(bookings));
    localStorage.setItem('rr_users', JSON.stringify(users));
}

function nav() {
    $('#myLink').hidden = !session;
    $('#adminLink').hidden = session?.role !== 'admin';
    $('#loginLink').hidden = !!session;
    $('#logoutLink').hidden = !session;
    $('#regLink').hidden = !!session;
}

function notice(text) {
    return `<div class="notice">${esc(text)}</div>`;
}

function show(page = 'home', msg = '', id) {
    if (id) window.itemId = id;
    nav();
    
    let out = msg ? notice(msg) : '';

    // --- ГЛАВНАЯ СТРАНИЦА ---
    if (page === 'home') {
        out += `
        <section class="hero">
            <div>
                <p class="eyebrow">СПОРТ НАЧИНАЕТСЯ С ПРАВИЛЬНОГО ВЫБОРА</p>
                <h1>Снаряжение для<br><em>твоего маршрута.</em></h1>
                <p class="lead">Прокат спортивного инвентаря для гор, города и путешествий. Выбирай оборудование, проверяй доступность и оформляй заявку.</p>
                <button class="btn" onclick="show('catalog')">Открыть каталог ↗</button>
            </div>
            <div class="hero-art">
                <div class="sun"></div>
                <div class="mountain m1"></div>
                <div class="mountain m2"></div>
                <div class="mountain m3"></div>
                <div class="art-label">ВЫБИРАЙ<br><small>И ОТДЫХАЙ</small></div>
            </div>
        </section>
        
        <section class="intro">
            <div><span class="eyebrow">КАК ЭТО РАБОТАЕТ</span><h2>Три шага до старта</h2></div>
            <div class="steps">
                <article><b>01</b><h3>Выбери</h3><p>Найди нужный инвентарь в каталоге.</p></article>
                <article><b>02</b><h3>Забронируй</h3><p>Укажи даты и количество единиц.</p></article>
                <article><b>03</b><h3>Забери</h3><p>Дождись подтверждения заявки.</p></article>
            </div>
        </section>
        
        <section class="features" style="padding: 65px 0; border-top: 1px solid var(--line); display: grid; grid-template-columns: repeat(3, 1fr); gap: 30px;">
            <div>
                <h3 style="font: 800 20px Manrope; margin-bottom: 10px; color: var(--navy);">100% Проверка</h3>
                <p style="font-size: 13px; color: var(--muted); line-height: 1.6;">Каждая единица инвентаря проходит тщательный осмотр перед выдачей. Ваша безопасность — наш приоритет.</p>
            </div>
            <div>
                <h3 style="font: 800 20px Manrope; margin-bottom: 10px; color: var(--navy);">Выгодные цены</h3>
                <p style="font-size: 13px; color: var(--muted); line-height: 1.6;">Прозрачное ценообразование без скрытых платежей. Оплачивайте только те дни, когда действительно используете снаряжение.</p>
            </div>
            <div>
                <h3 style="font: 800 20px Manrope; margin-bottom: 10px; color: var(--navy);">Быстрое оформление</h3>
                <p style="font-size: 13px; color: var(--muted); line-height: 1.6;">Забронируйте инвентарь онлайн за пару минут. Заберите заказ в удобное время без очередей и бумажной волокиты.</p>
            </div>
        </section>`;
    }

    // --- КАТАЛОГ ---
    if (page === 'catalog') {
        let q = window.q || '';
        let cat = window.cat || 'Все категории';
        let filtered = items.filter(x => 
            x.active && 
            x.name.toLowerCase().includes(q.toLowerCase()) && 
            (cat === 'Все категории' || x.category === cat)
        );
        
        let p = window.p || 1;
        let per = 8;
        let arr = filtered.slice((p - 1) * per, p * per);

        out += `
        <div class="section-head">
            <div><span class="eyebrow">ПОДБЕРИ СВОЁ СНАРЯЖЕНИЕ</span><h1>Каталог <em>инвентаря</em></h1></div>
            <span class="muted">${filtered.length} позиций</span>
        </div>
        
        <form class="filters" onsubmit="event.preventDefault();window.q=this.q.value;window.cat=this.cat.value;window.p=1;show('catalog')">
            <input name="q" placeholder="Поиск по названию..." value="${esc(q)}">
            <select name="cat">
                ${['Все категории', ...new Set(items.map(x => x.category))].map(c => 
                    `<option ${cat === c ? 'selected' : ''}>${esc(c)}</option>`
                ).join('')}
            </select>
            <button class="btn">Найти</button>
        </form>
        
        <div class="grid">
            ${arr.map(x => `
            <article class="product">
                <a class="product-visual ${x.image ? '' : 'v' + (x.id % 5)}" href="#" onclick="show('item', '', ${x.id})" 
                   style="${x.image ? `background-image: url('${x.image}'); background-size: cover; background-position: center; background-repeat: no-repeat;` : ''}">
                    ${!x.image ? `<span>${esc(x.category)}</span><strong>${String(x.id).padStart(2, '0')}</strong><i>↗</i>` : ''}
                </a>
                <div class="product-info">
                    <h3>${esc(x.name)}</h3>
                    <p>${esc(x.description)}</p>
                    <div class="price">${x.price.toLocaleString('ru-RU')} ₽ <small>/ сутки</small></div>
                    <div class="stock">Доступно: ${x.qty}</div>
                    <a class="textlink" href="#" onclick="show('item','',${x.id})">Подробнее →</a>
                </div>
            </article>`).join('')}
        </div>
        
        ${filtered.length ? `
        <div class="pagination">
            ${Array.from({ length: Math.ceil(filtered.length / per) }, (_, i) => 
                `<a class="${p === i + 1 ? 'current' : ''}" href="#" onclick="window.p=${i + 1};show('catalog')">${i + 1}</a>`
            ).join('')}
        </div>` : '<div class="empty">По вашему запросу ничего не найдено.</div>'}`;
    }

    // --- КАРТОЧКА ТОВАРА ---
    if (page === 'item') {
        let x = items.find(i => i.id === window.itemId && i.active);
        out += x ? `
        <div class="detail">
            <div class="detail-art ${x.image ? '' : 'v' + (x.id % 5)}" 
                 style="${x.image ? `background-image: url('${x.image}'); background-size: cover; background-position: center; background-repeat: no-repeat; background-color: #dce4e4;` : ''}">
                ${!x.image ? `<span>СПОРТ ПРОКАТ / ИНВЕНТАРЬ</span><b>${esc(x.category)}</b>` : ''}
            </div>
            <div>
                <span class="eyebrow">КАРТОЧКА ОБОРУДОВАНИЯ</span>
                <h1>${esc(x.name)}</h1>
                <p class="lead">${esc(x.description)}</p>
                <div class="price big">${x.price.toLocaleString('ru-RU')} ₽ <small>/ сутки</small></div>
                <p>Доступное количество: <b>${x.qty}</b></p>
                <form class="booking" onsubmit="book(event, ${x.id})">
                    <label>Дата начала<input name="from" type="date" min="${new Date().toISOString().slice(0, 10)}" required></label>
                    <label>Дата окончания<input name="to" type="date" required></label>
                    <label>Количество<input name="qty" type="number" min="1" max="${x.qty}" value="1" required></label>
                    <button class="btn">Оформить заявку</button>
                </form>
                ${!session ? '<p class="muted">Для оформления заявки необходимо войти.</p>' : ''}
            </div>
        </div>` : '<div class="empty">Позиция не найдена.</div>';
    }

    // --- ВХОД ---
    if (page === 'login') {
        out += `
        <div class="login">
            <span class="eyebrow">ЛИЧНЫЙ КАБИНЕТ</span>
            <h1>С возвращением.</h1>
            <p class="muted">Войдите, чтобы управлять заявками.</p>
            <form class="stack" onsubmit="login(event)">
                <label>Электронная почта<input name="email" type="email" required></label>
                <label>Пароль<input name="pass" type="password" required></label>
                <button class="btn">Войти</button>
            </form>
            <div class="demo">Администратор: admin@prokat.local / Admin123!<br>Клиент: client@prokat.local / Client123!</div>
            <p class="muted" style="margin-top:15px;text-align:center;">Нет аккаунта? <a href="#" onclick="show('register')" style="color:#b58b00;font-weight:bold;">Зарегистрироваться</a></p>
        </div>`;
    }

    // --- РЕГИСТРАЦИЯ ---
    if (page === 'register') {
        out += `
        <div class="login">
            <span class="eyebrow">СОЗДАНИЕ АККАУНТА</span>
            <h1>Регистрация.</h1>
            <p class="muted">Создайте аккаунт, чтобы бронировать инвентарь.</p>
            <form class="stack" onsubmit="register(event)">
                <label>Ваше имя<input name="name" type="text" required></label>
                <label>Электронная почта<input name="email" type="email" required></label>
                <label>Пароль (мин. 6 символов)<input name="pass" type="password" minlength="6" required></label>
                <button class="btn">Зарегистрироваться</button>
            </form>
            <p class="muted" style="margin-top:15px;text-align:center;">Уже есть аккаунт? <a href="#" onclick="show('login')" style="color:#b58b00;font-weight:bold;">Войти</a></p>
        </div>`;
    }

    // --- МОИ ЗАЯВКИ ---
    if (page === 'my') {
        if (!session) return show('login', 'Сначала войдите в систему.');
        let own = bookings.filter(b => session.role === 'admin' || b.user === session.email);
        out += `
        <div class="section-head"><h1>Мои <em>заявки</em></h1></div>
        <div class="tablewrap">
            <table>
                <tr><th>Клиент</th><th>Инвентарь</th><th>Период</th><th>Кол-во</th><th>Статус</th></tr>
                ${own.map(b => `
                <tr>
                    <td>${esc(b.user)}</td>
                    <td>${esc(items.find(i => i.id === b.item)?.name || 'Позиция')}</td>
                    <td>${b.from} — ${b.to}</td>
                    <td>${b.qty}</td>
                    <td>${b.status}</td>
                </tr>`).join('')}
            </table>
        </div>`;
    }

    // --- АДМИН-ПАНЕЛЬ ---
    if (page === 'admin') {
        if (session?.role !== 'admin') return show('home', 'Доступ запрещён: требуется роль администратора.');
        out += `
        <div class="section-head"><h1>Управление <em>прокатом</em></h1></div>
        
        <section class="adminbox">
            <h2>Добавить инвентарь</h2>
            <form class="filters" onsubmit="addItem(event)">
                <input name="name" placeholder="Название" required>
                <select name="category">${[...new Set(items.map(i => i.category))].map(c => `<option>${esc(c)}</option>`).join('')}</select>
                <input name="price" type="number" min=".01" step=".01" placeholder="Цена/сутки" required>
                <input name="qty" type="number" min="0" placeholder="Количество" required>
                <input name="image" placeholder="Путь к фото (pic/1.jpg)">
                <button class="btn">Добавить</button>
            </form>
            <div class="tablewrap">
                <table>
                    <tr><th>Название</th><th>Категория</th><th>Цена</th><th>Остаток</th><th>Действие</th></tr>
                    ${items.filter(i => i.active).map(i => `
                    <tr>
                        <td>${esc(i.name)}</td>
                        <td>${esc(i.category)}</td>
                        <td>${i.price} ₽</td>
                        <td>${i.qty}</td>
                        <td><button class="smallbtn" onclick="removeItem(${i.id})">Снять</button></td>
                    </tr>`).join('')}
                </table>
            </div>
        </section>
        
        <section class="adminbox">
            <h2>Заявки</h2>
            <div class="tablewrap">
                <table>
                    <tr><th>Клиент</th><th>Инвентарь</th><th>Период</th><th>Кол-во</th><th>Статус</th><th>Действие</th></tr>
                    ${bookings.map((b, i) => `
                    <tr>
                        <td>${esc(b.user)}</td>
                        <td>${esc(items.find(x => x.id === b.item)?.name || '')}</td>
                        <td>${b.from} — ${b.to}</td>
                        <td>${b.qty}</td>
                        <td>${b.status}</td>
                        <td>
                            <button class="smallbtn" onclick="status(${i}, 'Подтверждена')">Подтвердить</button>
                            <button class="smallbtn" onclick="status(${i}, 'Отклонена')">Отклонить</button>
                        </td>
                    </tr>`).join('')}
                </table>
            </div>
        </section>`;
    }

    $('#app').innerHTML = out;
    nav();
}


// ==========================================
// 4. ДЕЙСТВИЯ (Авторизация, Бронирование, Админка)
// ==========================================

function login(ev) {
    ev.preventDefault();
    let f = new FormData(ev.target);
    let email = f.get('email');
    let pass = f.get('pass');
    let u = users.find(x => x.email === email && x.pass === pass);
    
    if (u) {
        session = { email, role: u.role };
        localStorage.setItem('rr_user', JSON.stringify(session));
        show('home', 'Вы успешно вошли.');
    } else {
        show('login', 'Неверный email или пароль.');
    }
}

function register(ev) {
    ev.preventDefault();
    let f = new FormData(ev.target);
    let name = f.get('name');
    let email = f.get('email');
    let pass = f.get('pass');
    
    if (users.find(x => x.email === email)) {
        return show('register', 'Пользователь с таким email уже существует.');
    }
    
    users.push({ email, pass, role: 'customer', name });
    save();
    
    session = { email, role: 'customer', name };
    localStorage.setItem('rr_user', JSON.stringify(session));
    show('home', 'Регистрация прошла успешно. Добро пожаловать!');
}

function logout() {
    session = null;
    localStorage.removeItem('rr_user');
    show('home', 'Вы вышли из системы.');
}

function book(ev, id) {
    ev.preventDefault();
    if (!session) return show('login', 'Для оформления заявки войдите в систему.');
    
    let f = new FormData(ev.target);
    let from = f.get('from');
    let to = f.get('to');
    let qty = +f.get('qty');
    let x = items.find(i => i.id === id);
    
    if (to < from || from < new Date().toISOString().slice(0, 10) || qty < 1) {
        return show('item', 'Проверьте даты и количество.', id);
    }
    
    let reserved = bookings
        .filter(b => b.item === id && ['Новая', 'Подтверждена'].includes(b.status) && !(b.to < from || b.from > to))
        .reduce((s, b) => s + b.qty, 0);
        
    if (qty + reserved > x.qty) {
        return show('item', 'Недостаточно свободного количества на выбранный период.', id);
    }
    
    bookings.push({ user: session.email, item: id, from, to, qty, status: 'Новая' });
    save();
    show('my', 'Заявка создана и ожидает подтверждения.');
}

function addItem(ev) {
    ev.preventDefault();
    let f = new FormData(ev.target);
    
    items.push({
        id: Math.max(0, ...items.map(i => i.id)) + 1,
        name: f.get('name'),
        category: f.get('category'),
        price: +f.get('price'),
        qty: +f.get('qty'),
        image: f.get('image') || '',
        active: true,
        description: 'Новая позиция каталога.'
    });
    
    save();
    show('admin', 'Позиция добавлена.');
}

function removeItem(id) {
    if (confirm('Снять позицию с публикации?')) {
        items.find(x => x.id === id).active = false;
        save();
        show('admin', 'Позиция снята с публикации.');
    }
}

function status(i, s) {
    bookings[i].status = s;
    save();
    show('admin', 'Статус заявки обновлён.');
}

// Запуск приложения
show('home');