<?php
require_once 'config.php';
require_once 'functions.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Таблица размеров | MONOCHROME</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/page.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="container page-content">
        <h1>Таблица размеров</h1>
        
        <div class="size-table-wrapper">
            <table class="size-table">
                <thead>
                    <tr>
                        <th>Российский размер</th>
                        <th>Международный</th>
                        <th>Обхват груди (см)</th>
                        <th>Обхват талии (см)</th>
                        <th>Обхват бедер (см)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td>40-42</td><td>XS</td><td>80-84</td><td>60-64</td><td>86-90</td></tr>
                    <tr><td>42-44</td><td>S</td><td>84-88</td><td>64-68</td><td>90-94</td></tr>
                    <tr><td>44-46</td><td>M</td><td>88-92</td><td>68-72</td><td>94-98</td></tr>
                    <tr><td>46-48</td><td>L</td><td>92-96</td><td>72-76</td><td>98-102</td></tr>
                    <tr><td>48-50</td><td>XL</td><td>96-100</td><td>76-80</td><td>102-106</td></tr>
                </tbody>
            </table>
        </div>
        
        <div class="page-section">
            <h2>Как измерить</h2>
            <ul>
                <li><strong>Обхват груди:</strong> измеряется по самым выступающим точкам груди</li>
                <li><strong>Обхват талии:</strong> измеряется по самому узкому месту</li>
                <li><strong>Обхват бедер:</strong> измеряется по самым выступающим точкам ягодиц</li>
            </ul>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>
</body>
</html>