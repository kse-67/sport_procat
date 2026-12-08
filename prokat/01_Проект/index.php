<?php
declare(strict_types=1);
session_start();
const DB_FILE = __DIR__ . '/../02_Данные/rental.sqlite';

function db(): PDO {
 static $pdo=null;
 if (!$pdo) {
  $pdo=new PDO('sqlite:'.DB_FILE);
  $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
  $pdo->exec('PRAGMA foreign_keys=ON');
  
  $pdo->exec("CREATE TABLE IF NOT EXISTS categories(id INTEGER PRIMARY KEY, name TEXT UNIQUE NOT NULL)");
  $pdo->exec("CREATE TABLE IF NOT EXISTS equipment(id INTEGER PRIMARY KEY, category_id INTEGER NOT NULL REFERENCES categories(id), name TEXT NOT NULL, description TEXT NOT NULL DEFAULT '', price REAL NOT NULL CHECK(price>0), quantity INTEGER NOT NULL CHECK(quantity>=0), active INTEGER NOT NULL DEFAULT 1, image TEXT DEFAULT '')");
  $pdo->exec("CREATE TABLE IF NOT EXISTS users(id INTEGER PRIMARY KEY, name TEXT NOT NULL, email TEXT UNIQUE NOT NULL, password_hash TEXT NOT NULL, role TEXT NOT NULL CHECK(role IN ('customer','admin')))");
  $pdo->exec("CREATE TABLE IF NOT EXISTS bookings(id INTEGER PRIMARY KEY, user_id INTEGER NOT NULL REFERENCES users(id), equipment_id INTEGER NOT NULL REFERENCES equipment(id), date_from TEXT NOT NULL, date_to TEXT NOT NULL, quantity INTEGER NOT NULL CHECK(quantity>0), status TEXT NOT NULL DEFAULT 'new', created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)");
  $pdo->exec("CREATE INDEX IF NOT EXISTS idx_equipment_category ON equipment(category_id)");
  $pdo->exec("CREATE INDEX IF NOT EXISTS idx_equipment_active ON equipment(active)");
  
  $count=(int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
  if (!$count) {
   foreach(['Лыжи и сноуборды','Защита','Экипировка','Велоспорт','Туризм'] as $c){$s=$pdo->prepare('INSERT INTO categories(name) VALUES(?)');$s->execute([$c]);}
   
   
   $items=[
    ['Горные лыжи Atomic',1,1800,8,'pic/1.jpg'],
    ['Горные лыжи Head',1,1600,6,'pic/2.jpg'],
    ['Сноуборд Burton',1,1900,5,'pic/3.jpg'],
    ['Детские лыжи',1,900,7,'pic/4.jpg'],
    ['Шлем защитный',2,450,15,'pic/5.jpg'],
    ['Защита спины',2,500,8,'pic/6.jpg'],
    ['Наколенники',2,250,12,'pic/7.jpg'],
    ['Защитные очки',2,350,10,'pic/8.jpg'],
    ['Лыжные ботинки',3,700,10,''],
    ['Куртка мембранная',3,800,6,''],
    ['Перчатки утеплённые',3,200,20,''],
    ['Палки лыжные',3,180,18,''],
    ['Горный велосипед',4,2200,5,''],
    ['Шлем велосипедный',4,400,9,''],
    ['Набор велофонарей',4,150,12,''],
    ['Палатка двухместная',5,900,4,''],
    ['Спальный мешок',5,450,10,''],
    ['Треккинговые палки',5,300,8,''],
    ['Сноуборд детский',1,1100,4,''],
    ['Ботинки сноубордические',3,650,7,'']
   ];
   
   $s=$pdo->prepare('INSERT INTO equipment(category_id,name,description,price,quantity,image) VALUES(?,?,?,?,?,?)');
   foreach($items as $x)$s->execute([$x[1],$x[0],'Спортивный инвентарь в хорошем техническом состоянии. Перед выдачей проводится осмотр.',$x[2],$x[3],$x[4]]);
  }
  $uc=(int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
  if (!$uc) {
   $u=$pdo->prepare('INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,?)');
   $u->execute(['Администратор','admin@prokat.local',password_hash('Admin123!',PASSWORD_DEFAULT),'admin']);
   $u->execute(['Тестовый клиент','client@prokat.local',password_hash('Client123!',PASSWORD_DEFAULT),'customer']);
  }
 }
 return $pdo;
}

function e($v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function csrf(): string {if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return $_SESSION['csrf'];}
function check_csrf(): void {if(!hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')){http_response_code(400);exit('Некорректный запрос. Обновите страницу.');}}
function user(): ?array{return $_SESSION['user']??null;}
function admin(): bool{return (user()['role']??'')==='admin';}
function require_login(): void {if(!user()){header('Location: ?page=login');exit;}}
function require_admin(): void {require_login();if(!admin()){http_response_code(403);exit('Недостаточно прав доступа.');}}
function go(string $url): never {header('Location: '.$url);exit;}

$pdo=db(); $page=$_GET['page']??'home'; $flash=$_SESSION['flash']??''; unset($_SESSION['flash']);

if($_SERVER['REQUEST_METHOD']==='POST'){
 check_csrf(); $action=$_POST['action']??'';
 
 if($action==='login'){
  $s=$pdo->prepare('SELECT * FROM users WHERE email=?');$s->execute([trim($_POST['email']??'')]);$u=$s->fetch(PDO::FETCH_ASSOC);
  if($u && password_verify($_POST['password']??'',$u['password_hash'])){session_regenerate_id(true);$_SESSION['user']=['id'=>$u['id'],'name'=>$u['name'],'role'=>$u['role']];$_SESSION['flash']='Вы успешно вошли.';go('?');}
  $_SESSION['flash']='Неверный email или пароль.';go('?page=login');
 }
 
 if($action==='register'){
  $name=trim($_POST['name']??''); $email=trim($_POST['email']??''); $pass=$_POST['password']??'';
  if($name===''||$email===''||strlen($pass)<6){$_SESSION['flash']='Заполните все поля. Пароль должен быть не менее 6 символов.';go('?page=register');}
  $s=$pdo->prepare('SELECT id FROM users WHERE email=?');$s->execute([$email]);
  if($s->fetch()){$_SESSION['flash']='Пользователь с таким email уже существует.';go('?page=register');}
  
  $s=$pdo->prepare('INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,"customer")');
  $s->execute([$name,$email,password_hash($pass,PASSWORD_DEFAULT)]);
  
  $uid=$pdo->lastInsertId();
  session_regenerate_id(true);
  $_SESSION['user']=['id'=>$uid,'name'=>$name,'role'=>'customer'];
  $_SESSION['flash']='Регистрация прошла успешно. Добро пожаловать!';
  go('?');
 }
 
 if($action==='logout'){$_SESSION=[];session_regenerate_id(true);go('?');}
 
 if($action==='book'){
  require_login();$id=(int)($_POST['equipment_id']??0);$from=$_POST['date_from']??'';$to=$_POST['date_to']??'';$qty=(int)($_POST['quantity']??0);
  if(!$from||!$to||$to<$from||$qty<1){$_SESSION['flash']='Проверьте даты и количество.';go('?page=item&id='.$id);}
  $pdo->beginTransaction();
  try{
   $s=$pdo->prepare('SELECT * FROM equipment WHERE id=? AND active=1');$s->execute([$id]);$it=$s->fetch(PDO::FETCH_ASSOC);
   if(!$it)throw new Exception('Позиция недоступна.');
   $s=$pdo->prepare("SELECT COALESCE(SUM(quantity),0) FROM bookings WHERE equipment_id=? AND status IN ('new','approved') AND NOT(date_to<? OR date_from>?)");
   $s->execute([$id,$from,$to]);$reserved=(int)$s->fetchColumn();
   if($qty+$reserved>(int)$it['quantity'])throw new Exception('Недостаточно свободного количества на выбранный период.');
   $s=$pdo->prepare('INSERT INTO bookings(user_id,equipment_id,date_from,date_to,quantity) VALUES(?,?,?,?,?)');
   $s->execute([user()['id'],$id,$from,$to,$qty]);$pdo->commit();$_SESSION['flash']='Заявка создана. Ожидает подтверждения администратора.';go('?page=my');
  }catch(Throwable $ex){$pdo->rollBack();$_SESSION['flash']=$ex->getMessage();go('?page=item&id='.$id);}
 }
 if($action==='save_item'){
  require_admin();$id=(int)($_POST['id']??0);$name=trim($_POST['name']??'');$cat=(int)($_POST['category_id']??0);$price=(float)($_POST['price']??0);$qty=(int)($_POST['quantity']??-1);$desc=trim($_POST['description']??'');$image=trim($_POST['image']??'');
  if($name===''||$price<=0||$qty<0){$_SESSION['flash']='Название обязательно, цена должна быть больше нуля, остаток — неотрицательным.';go('?page=admin');}
  if($id){$s=$pdo->prepare('UPDATE equipment SET category_id=?,name=?,description=?,price=?,quantity=?,image=? WHERE id=?');$s->execute([$cat,$name,$desc,$price,$qty,$image,$id]);}
  else{$s=$pdo->prepare('INSERT INTO equipment(category_id,name,description,price,quantity,image) VALUES(?,?,?,?,?,?)');$s->execute([$cat,$name,$desc,$price,$qty,$image]);}
  $_SESSION['flash']='Позиция сохранена.';go('?page=admin');
 }
 if($action==='delete_item'){require_admin();$s=$pdo->prepare('UPDATE equipment SET active=0 WHERE id=?');$s->execute([(int)$_POST['id']]);$_SESSION['flash']='Позиция снята с публикации.';go('?page=admin');}
 if($action==='status'){require_admin();$s=$pdo->prepare("UPDATE bookings SET status=? WHERE id=?");$s->execute([$_POST['status']==='approved'?'approved':'rejected',(int)$_POST['id']]);$_SESSION['flash']='Статус заявки обновлён.';go('?page=admin');}
}
$cats=$pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $page==='catalog'?'Каталог спортивного инвентаря':($page==='home'?'Прокат спортивного инвентаря':'Личный кабинет — прокат спортивного инвентаря') ?></title>
<meta name="description" content="Прокат лыж, сноубордов, защиты и спортивного оборудования. Каталог, цены и оформление заявки онлайн.">
<link rel="stylesheet" href="style.css?v=1.2"></head><body>
<header class="top"><a class="brand" href="?">СПОРТ<span>ПРОКАТ</span></a><nav><a href="?">Главная</a><a href="?page=catalog">Каталог</a><?php if(user()):?><a href="?page=my">Мои заявки</a><?php if(admin()):?><a href="?page=admin">Администрирование</a><?php endif;?><form method="post" class="inline"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="logout"><button class="linkbtn">Выйти</button></form><?php else:?><a href="?page=login">Войти</a><a href="?page=register">Регистрация</a><?php endif;?></nav></header>
<main><?php if($flash):?><div class="notice"><?=e($flash)?></div><?php endif;?>
<?php if($page==='home'):?>
<section class="hero"><div><p class="eyebrow">СПОРТ НАЧИНАЕТСЯ С ПРАВИЛЬНОГО ВЫБОРА</p><h1>Снаряжение для<br><em>твоего маршрута.</em></h1><p class="lead">Прокат спортивного инвентаря для гор, города и путешествий. Выбирай оборудование, проверяй доступность и оформляй заявку.</p><a class="btn" href="?page=catalog">Открыть каталог <b>↗</b></a></div><div class="hero-art"><div class="sun"></div><div class="mountain m1"></div><div class="mountain m2"></div><div class="mountain m3"></div><div class="art-label">ВЫБИРАЙ<br><small>И ОТДЫХАЙ</small></div></div></section>
<section class="intro"><div><span class="eyebrow">КАК ЭТО РАБОТАЕТ</span><h2>Три шага до старта</h2></div><div class="steps"><article><b>01</b><h3>Выбери</h3><p>Найди нужный инвентарь в каталоге.</p></article><article><b>02</b><h3>Забронируй</h3><p>Укажи даты и количество единиц.</p></article><article><b>03</b><h3>Забери</h3><p>Дождись подтверждения заявки.</p></article></div></section>
<section class="features" style="padding: 65px 0; border-top: 1px solid var(--line); display: grid; grid-template-columns: repeat(3, 1fr); gap: 30px;">
    <div><h3 style="font: 800 20px Manrope; margin-bottom: 10px; color: var(--navy);">100% Проверка</h3><p style="font-size: 13px; color: var(--muted); line-height: 1.6;">Каждая единица инвентаря проходит тщательный осмотр перед выдачей. Ваша безопасность — наш приоритет.</p></div>
    <div><h3 style="font: 800 20px Manrope; margin-bottom: 10px; color: var(--navy);">Выгодные цены</h3><p style="font-size: 13px; color: var(--muted); line-height: 1.6;">Прозрачное ценообразование без скрытых платежей. Оплачивайте только те дни, когда действительно используете снаряжение.</p></div>
    <div><h3 style="font: 800 20px Manrope; margin-bottom: 10px; color: var(--navy);">Быстрое оформление</h3><p style="font-size: 13px; color: var(--muted); line-height: 1.6;">Забронируйте инвентарь онлайн за пару минут. Заберите заказ в удобное время без очередей и бумажной волокиты.</p></div>
</section>
<?php elseif($page==='catalog'):
$q=trim($_GET['q']??'');$cat=(int)($_GET['cat']??0);$pageNo=max(1,(int)($_GET['p']??1));$limit=8;$where='e.active=1';$args=[];
if($q!==''){$where.=' AND e.name LIKE ?';$args[]='%'.$q.'%';}if($cat){$where.=' AND e.category_id=?';$args[]=$cat;}
$s=$pdo->prepare("SELECT COUNT(*) FROM equipment e WHERE $where");$s->execute($args);$total=(int)$s->fetchColumn();$pages=max(1,(int)ceil($total/$limit));
$s=$pdo->prepare("SELECT e.*,c.name category FROM equipment e JOIN categories c ON c.id=e.category_id WHERE $where ORDER BY e.id LIMIT $limit OFFSET ".(($pageNo-1)*$limit));$s->execute($args);$items=$s->fetchAll(PDO::FETCH_ASSOC);?>
<div class="section-head"><div><span class="eyebrow">ПОДБЕРИ СВОЁ СНАРЯЖЕНИЕ</span><h1>Каталог <em>инвентаря</em></h1></div><span class="muted"><?= $total ?> позиций</span></div>
<form class="filters" method="get"><input type="hidden" name="page" value="catalog"><input name="q" placeholder="Поиск по названию..." value="<?=e($q)?>"><select name="cat"><option value="0">Все категории</option><?php foreach($cats as $c):?><option value="<?=$c['id']?>" <?=$cat===$c['id']?'selected':''?>><?=e($c['name'])?></option><?php endforeach;?></select><button class="btn">Найти</button></form>
<div class="grid">
<?php foreach($items as $it):?>
<article class="product">
    <a class="product-visual <?= $it['image'] ? '' : 'v'.($it['id']%5) ?>" href="?page=item&id=<?=$it['id']?>" style="<?= $it['image'] ? "background-image: url('".e($it['image'])."'); background-size: cover; background-position: center; background-repeat: no-repeat;" : "" ?>">
        <?php if(!$it['image']): ?>
            <span><?=e($it['category'])?></span><strong><?=str_pad((string)$it['id'],2,'0',STR_PAD_LEFT)?></strong><i>↗</i>
        <?php endif; ?>
    </a>
    <div class="product-info"><h3><?=e($it['name'])?></h3><p><?=e($it['description'])?></p><div class="price"><?=number_format((float)$it['price'],0,'.',' ')?> ₽ <small>/ сутки</small></div><div class="stock">Доступно: <?= (int)$it['quantity'] ?></div><a class="textlink" href="?page=item&id=<?=$it['id']?>">Подробнее →</a></div>
</article>
<?php endforeach;?>
</div>
<?php if(!$items):?><div class="empty">По вашему запросу ничего не найдено. Измените фильтр.</div><?php endif;?>
<div class="pagination"><?php for($n=1;$n<=$pages;$n++):?><a class="<?=$n===$pageNo?'current':''?>" href="?page=catalog&q=<?=urlencode($q)?>&cat=<?=$cat?>&p=<?=$n?>"><?=$n?></a><?php endfor;?></div>

<?php elseif($page==='item'):
$id=(int)($_GET['id']??0);$s=$pdo->prepare('SELECT e.*,c.name category FROM equipment e JOIN categories c ON c.id=e.category_id WHERE e.id=? AND e.active=1');$s->execute([$id]);$it=$s->fetch(PDO::FETCH_ASSOC);if(!$it):?><div class="empty">Позиция не найдена.</div><?php else:?>
<div class="detail">
    <div class="detail-art <?= $it['image'] ? '' : 'v'.($it['id']%5) ?>" style="<?= $it['image'] ? "background-image: url('".e($it['image'])."'); background-size: cover; background-position: center; background-repeat: no-repeat;" : "" ?>">
        <?php if(!$it['image']): ?>
            <span>СПОРТ ПРОКАТ / ИНВЕНТАРЬ</span><b><?=e($it['category'])?></b>
        <?php endif; ?>
    </div>
    <div><span class="eyebrow">КАРТОЧКА ОБОРУДОВАНИЯ</span><h1><?=e($it['name'])?></h1><p class="lead"><?=e($it['description'])?></p><div class="price big"><?=number_format((float)$it['price'],0,'.',' ')?> ₽ <small>/ сутки</small></div><p>Доступное количество: <b><?=$it['quantity']?></b></p><form method="post" class="booking"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="book"><input type="hidden" name="equipment_id" value="<?=$it['id']?>"><label>Дата начала<input type="date" name="date_from" required min="<?=date('Y-m-d')?>"></label><label>Дата окончания<input type="date" name="date_to" required min="<?=date('Y-m-d')?>"></label><label>Количество<input type="number" name="quantity" min="1" max="<?=$it['quantity']?>" value="1" required></label><button class="btn">Оформить заявку</button></form><?php if(!user()):?><p class="muted">Для оформления заявки необходимо <a href="?page=login">войти</a>.</p><?php endif;?></div>
</div>
<?php endif;?>
<?php elseif($page==='login'):?><div class="login"><span class="eyebrow">ЛИЧНЫЙ КАБИНЕТ</span><h1>С возвращением.</h1><p class="muted">Войдите, чтобы управлять заявками.</p><form method="post" class="stack"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="login"><label>Электронная почта<input type="email" name="email" required autocomplete="username"></label><label>Пароль<input type="password" name="password" required autocomplete="current-password"></label><button class="btn">Войти</button></form><div class="demo">Учебный администратор: admin@prokat.local / Admin123!<br>Клиент: client@prokat.local / Client123!</div><p class="muted" style="margin-top:15px;text-align:center;">Нет аккаунта? <a href="?page=register" style="color:#b58b00;font-weight:bold;">Зарегистрироваться</a></p></div>
<?php elseif($page==='register'):?><div class="login"><span class="eyebrow">СОЗДАНИЕ АККАУНТА</span><h1>Регистрация.</h1><p class="muted">Создайте аккаунт, чтобы бронировать инвентарь.</p><form method="post" class="stack"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="register"><label>Ваше имя<input type="text" name="name" required></label><label>Электронная почта<input type="email" name="email" required autocomplete="username"></label><label>Пароль (мин. 6 символов)<input type="password" name="password" required autocomplete="new-password"></label><button class="btn">Зарегистрироваться</button></form><p class="muted" style="margin-top:15px;text-align:center;">Уже есть аккаунт? <a href="?page=login" style="color:#b58b00;font-weight:bold;">Войти</a></p></div>
<?php elseif($page==='my'):require_login();$s=$pdo->prepare('SELECT b.*,e.name equipment FROM bookings b JOIN equipment e ON e.id=b.equipment_id WHERE b.user_id=? ORDER BY b.id DESC');$s->execute([user()['id']]);?><div class="section-head"><div><span class="eyebrow">ЛИЧНЫЙ КАБИНЕТ</span><h1>Мои <em>заявки</em></h1></div></div><div class="tablewrap"><table><tr><th>Инвентарь</th><th>Период</th><th>Кол-во</th><th>Статус</th></tr><?php foreach($s as $b):?><tr><td><?=e($b['equipment'])?></td><td><?=e($b['date_from'])?> — <?=e($b['date_to'])?></td><td><?=$b['quantity']?></td><td><?=e(['new'=>'Новая','approved'=>'Подтверждена','rejected'=>'Отклонена'][$b['status']]??'Неизвестно')?></td></tr><?php endforeach;?></table></div>
<?php elseif($page==='admin'):require_admin();$items=$pdo->query('SELECT e.*,c.name category FROM equipment e JOIN categories c ON c.id=e.category_id ORDER BY e.id DESC')->fetchAll(PDO::FETCH_ASSOC);$bookings=$pdo->query('SELECT b.*,e.name equipment,u.name customer FROM bookings b JOIN equipment e ON e.id=b.equipment_id JOIN users u ON u.id=b.user_id ORDER BY b.id DESC')->fetchAll(PDO::FETCH_ASSOC);?><div class="section-head"><div><span class="eyebrow">ПАНЕЛЬ УПРАВЛЕНИЯ</span><h1>Управление <em>прокатом</em></h1></div></div><section class="adminbox"><h2>Добавить инвентарь</h2><form method="post" class="filters"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="save_item"><input name="name" placeholder="Название" required><select name="category_id"><?php foreach($cats as $c):?><option value="<?=$c['id']?>"><?=e($c['name'])?></option><?php endforeach;?></select><input name="price" type="number" min=".01" step=".01" placeholder="Цена/сутки" required><input name="quantity" type="number" min="0" placeholder="Количество" required><input name="description" placeholder="Описание"><input name="image" placeholder="Путь к фото (pic/1.jpg)"><button class="btn">Сохранить</button></form><div class="tablewrap"><table><tr><th>Название</th><th>Категория</th><th>Цена</th><th>Остаток</th><th></th></tr><?php foreach($items as $it):?><tr><td><?=e($it['name'])?></td><td><?=e($it['category'])?></td><td><?=$it['price']?> ₽</td><td><?=$it['quantity']?></td><td><form method="post" onsubmit="return confirm('Снять позицию с публикации?')"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="delete_item"><input type="hidden" name="id" value="<?=$it['id']?>"><button class="smallbtn">Снять</button></form></td></tr><?php endforeach;?></table></div></section><section class="adminbox"><h2>Заявки</h2><div class="tablewrap"><table><tr><th>Клиент</th><th>Инвентарь</th><th>Период</th><th>Кол-во</th><th>Статус</th><th>Действие</th></tr><?php foreach($bookings as $b):?><tr><td><?=e($b['customer'])?></td><td><?=e($b['equipment'])?></td><td><?=e($b['date_from'])?> — <?=e($b['date_to'])?></td><td><?=$b['quantity']?></td><td><?=e(['new'=>'Новая','approved'=>'Подтверждена','rejected'=>'Отклонена'][$b['status']]??'Неизвестно')?></td><td><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?=$b['id']?>"><select name="status"><option value="approved">Подтвердить</option><option value="rejected">Отклонить</option></select><button class="smallbtn">OK</button></form></td></tr><?php endforeach;?></table></div></section>
<?php else:?><div class="empty">Страница не найдена.</div><?php endif;?></main><footer><a class="brand" href="?">СПОРТ<span>ПРОКАТ</span></a><p>Учебный проект · Прокат спортивного инвентаря</p><span>© <?=date('Y')?> СПОРТ ПРОКАТ</span></footer></body></html>