<?php
declare(strict_types=1);

// Allowlist ของหลักสูตรและอัตราค่าลงทะเบียนต่อวัน (บาท/วัน)
$courses = [
    'Web Development' => 500,
    'Data Analytics' => 700,
    'Artificial Intelligence' => 900,
    'Cybersecurity' => 800,
];

// ค่าเริ่มต้นของฟอร์ม (Sticky Form)
$values = [
    'applicant_id' => '',
    'full_name'    => '',
    'email'        => '',
    'course'       => '',
    'days'         => '',
];

$errors = [
    'applicant_id' => '',
    'full_name'    => '',
    'email'        => '',
    'course'       => '',
    'days'         => '',
];

$isSubmitted = false;
$isValid = false;
$totalFee = 0.0;
$ratePerDay = 0;
$daysInt = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isSubmitted = true;

    // รับค่าและ trim ช่องว่างหน้า-หลัง (ยกเว้นชื่ออาจเก็บตามที่กรอกหรือ trim เฉพาะขอบ)
    $values['applicant_id'] = isset($_POST['applicant_id']) ? trim((string)$_POST['applicant_id']) : '';
    $values['full_name']    = isset($_POST['full_name']) ? trim((string)$_POST['full_name']) : '';
    $values['email']        = isset($_POST['email']) ? trim((string)$_POST['email']) : '';
    $values['course']       = isset($_POST['course']) ? (string)$_POST['course'] : '';
    $values['days']         = isset($_POST['days']) ? trim((string)$_POST['days']) : '';

    // 1. ตรวจสอบรหัสผู้สมัคร: TR ตัวพิมพ์ใหญ่ ตามด้วยตัวเลข 3 หลัก
    if ($values['applicant_id'] === '' || !preg_match('/^TR[0-9]{3}$/', $values['applicant_id'])) {
        $errors['applicant_id'] = 'รหัสผู้สมัครต้องขึ้นต้นด้วย TR ตามด้วยตัวเลข 3 หลัก เช่น TR001';
    }

    // 2. ตรวจสอบชื่อ-นามสกุล: ไม่ว่าง ไม่เกิน 100 จุดรหัส Unicode และไม่มีตัวเลขหรือสัญลักษณ์พิเศษ
    $nameLength = mb_strlen($values['full_name'], 'UTF-8');
    if ($values['full_name'] === '') {
        $errors['full_name'] = 'กรุณากรอกชื่อ-นามสกุล';
    } elseif ($nameLength > 100) {
        $errors['full_name'] = 'ชื่อ-นามสกุลต้องมีความยาวไม่เกิน 100 ตัวอักษร';
    } elseif (!preg_match('/^[\p{L}\p{M}\s.\'-]+$/u', $values['full_name'])) {
        $errors['full_name'] = 'ชื่อ-นามสกุลต้องประกอบด้วยตัวอักษรเท่านั้น ห้ามมีตัวเลขหรือสัญลักษณ์พิเศษ';
    }

    // 3. ตรวจสอบอีเมล: ไม่ว่างและมีรูปแบบถูกต้อง
    if ($values['email'] === '') {
        $errors['email'] = 'กรุณากรอกอีเมล';
    } elseif (filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'รูปแบบอีเมลไม่ถูกต้อง เช่น Mungdow@example.com';
    }

    // 4. ตรวจสอบหลักสูตร: Allowlist เท่านั้น
    if (!array_key_exists($values['course'], $courses)) {
        $errors['course'] = 'กรุณาเลือกหลักสูตรจากรายการที่กำหนด';
    }

    // 5. ตรวจสอบจำนวนวัน: จำนวนเต็ม 1-3 วัน
    $filteredDays = filter_var(
        $values['days'],
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 3]]
    );
    if ($filteredDays === false) {
        $errors['days'] = 'จำนวนวันต้องอยู่ระหว่าง 1-3 วัน';
    } else {
        $daysInt = (int)$filteredDays;
    }

    // ตรวจสอบว่าไม่มี error ใดๆ เลย
    $hasError = false;
    foreach ($errors as $msg) {
        if ($msg !== '') {
            $hasError = true;
            break;
        }
    }

    if (!$hasError) {
        $isValid = true;
        $ratePerDay = $courses[$values['course']];
        $totalFee = (float)($ratePerDay * $daysInt);
    }
}

function e(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ระบบลงทะเบียนเข้าร่วมกิจกรรมอบรม</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(180deg, #e0f2fe 0%, #eff6ff 100%);
            min-height: 100vh;
            color: #0f172a;
            margin: 0;
            padding: 24px;
        }
        .ai-badge-box {
            max-width: 640px;
            margin: 0 auto 12px auto;
            background: #ffffff;
            border: 1px solid #bae6fd;
            border-radius: 8px;
            padding: 8px 14px;
            font-size: 0.8125rem;
            color: #0369a1;
            text-align: center;
            box-shadow: 0 2px 6px rgba(2, 132, 199, 0.06);
        }
        .container {
            max-width: 640px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #bae6fd;
            border-radius: 12px;
            padding: 28px;
            box-shadow: 0 8px 24px rgba(3, 105, 161, 0.08);
        }
        h1 {
            margin-top: 0;
            font-size: 1.5rem;
            color: #0c4a6e;
            border-bottom: 2px solid #bae6fd;
            padding-bottom: 12px;
        }
        .form-group {
            margin-bottom: 18px;
        }
        label {
            display: block;
            font-weight: 600;
            color: #0369a1;
            margin-bottom: 6px;
        }
        input[type="text"],
        input[type="email"],
        input[type="number"],
        select {
            width: 100%;
            padding: 10px 12px;
            background-color: #ffffff;
            border: 1.5px solid #60a5fa;
            border-radius: 8px;
            font-size: 1rem;
            color: #0f172a;
            box-shadow: inset 0 1px 2px rgba(15, 23, 42, 0.04);
        }
        input::placeholder {
            color: #64748b;
        }
        input:focus,
        select:focus {
            outline: none;
            background-color: #ffffff;
            border-color: #0284c7;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.22);
        }
        .error-text {
            color: #dc2626;
            font-size: 0.875rem;
            margin-top: 6px;
        }
        .alert-error {
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-weight: 600;
        }
        .btn-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn-fill-test {
            background-color: #e0f2fe;
            color: #0369a1;
            border: 1px solid #7dd3fc;
            padding: 12px 16px;
            font-size: 0.95rem;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            white-space: nowrap;
        }
        .btn-fill-test:hover {
            background-color: #bae6fd;
        }
        .btn-fill-invalid {
            background-color: #fff1f2;
            color: #be123c;
            border: 1px solid #fecdd3;
            padding: 12px 16px;
            font-size: 0.95rem;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            white-space: nowrap;
        }
        .btn-fill-invalid:hover {
            background-color: #ffe4e6;
        }
        .btn-submit {
            background-color: #0284c7;
            color: #ffffff;
            border: none;
            padding: 12px 24px;
            font-size: 1rem;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            flex: 1;
            min-width: 140px;
        }
        .btn-submit:hover {
            background-color: #0369a1;
        }
        .result-card {
            margin-top: 24px;
            background-color: #f0f9ff;
            border: 1px solid #7dd3fc;
            border-radius: 10px;
            padding: 20px;
        }
        .result-title {
            color: #0369a1;
            font-size: 1.15rem;
            font-weight: 700;
            margin-top: 0;
            margin-bottom: 12px;
        }
        .result-table {
            width: 100%;
            border-collapse: collapse;
        }
        .result-table td {
            padding: 8px 4px;
            border-bottom: 1px solid #bae6fd;
        }
        .result-table td:first-child {
            font-weight: 600;
            color: #0c4a6e;
            width: 40%;
        }
        .total-fee {
            font-size: 1.25rem;
            font-weight: 700;
            color: #0284c7;
        }
        .credit-wrapper {
            max-width: 640px;
            margin: 12px auto 0 auto;
            display: flex;
            justify-content: flex-end;
        }
        .credit-box {
            background: #ffffff;
            border: 1px solid #bae6fd;
            border-radius: 8px;
            padding: 8px 14px;
            font-size: 0.8125rem;
            color: #0369a1;
            box-shadow: 0 2px 6px rgba(2, 132, 199, 0.06);
            line-height: 1.5;
            text-align: right;
        }
    </style>
</head>
<body>
<div class="ai-badge-box">ใช้ AI Gemini ในการพัฒนา</div>
<div class="container">
    <h1>ลงทะเบียนเข้าร่วมกิจกรรมอบรม</h1>

    <?php if ($isSubmitted && !$isValid): ?>
        <div class="alert-error">กรุณาแก้ไขข้อมูลที่ไม่ถูกต้อง</div>
    <?php endif; ?>

    <form method="POST" action="" novalidate>
        <div class="form-group">
            <label for="applicant_id">รหัสผู้สมัคร</label>
            <input
                type="text"
                id="applicant_id"
                name="applicant_id"
                value="<?= e($values['applicant_id']) ?>"
                placeholder="เช่น TR001"
            >
            <?php if ($errors['applicant_id'] !== ''): ?>
                <div class="error-text"><?= e($errors['applicant_id']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="full_name">ชื่อ-นามสกุล</label>
            <input
                type="text"
                id="full_name"
                name="full_name"
                value="<?= e($values['full_name']) ?>"
                placeholder="เช่น เตวิช แสนโบราณ"
            >
            <?php if ($errors['full_name'] !== ''): ?>
                <div class="error-text"><?= e($errors['full_name']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="email">อีเมล</label>
            <input
                type="text"
                id="email"
                name="email"
                value="<?= e($values['email']) ?>"
                placeholder="เช่น Tevit@example.com"
            >
            <?php if ($errors['email'] !== ''): ?>
                <div class="error-text"><?= e($errors['email']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="course">หลักสูตรอบรม</label>
            <select id="course" name="course">
                <option value="">-- เลือกหลักสูตร --</option>
                <?php foreach ($courses as $courseName => $rate): ?>
                    <option
                        value="<?= e($courseName) ?>"
                        <?= ($values['course'] === $courseName) ? 'selected' : '' ?>
                    >
                        <?= e($courseName) ?> (<?= number_format($rate) ?> บาท/วัน)
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($errors['course'] !== ''): ?>
                <div class="error-text"><?= e($errors['course']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="days">จำนวนวันที่อบรม</label>
            <input
                type="number"
                id="days"
                name="days"
                value="<?= e($values['days']) ?>"
                placeholder="1 - 3"
            >
            <?php if ($errors['days'] !== ''): ?>
                <div class="error-text"><?= e($errors['days']) ?></div>
            <?php endif; ?>
        </div>

        <div class="btn-group">
            <button type="button" class="btn-fill-test" onclick="fillTestData()">กรอกข้อมูลทดสอบ</button>
            <button type="button" class="btn-fill-invalid" onclick="fillRandomInvalidData()">สุ่มข้อมูลผิด</button>
            <button type="submit" class="btn-submit">ลงทะเบียน</button>
        </div>
    </form>

    <?php if ($isValid): ?>
        <div class="result-card">
            <h2 class="result-title">ข้อมูลลงทะเบียนผ่านการตรวจสอบ</h2>
            <table class="result-table">
                <tr>
                    <td>รหัสผู้สมัคร</td>
                    <td><?= e($values['applicant_id']) ?></td>
                </tr>
                <tr>
                    <td>ชื่อ-นามสกุล</td>
                    <td><?= e($values['full_name']) ?></td>
                </tr>
                <tr>
                    <td>อีเมล</td>
                    <td><?= e($values['email']) ?></td>
                </tr>
                <tr>
                    <td>หลักสูตร</td>
                    <td><?= e($values['course']) ?> (<?= number_format($ratePerDay) ?> บาท/วัน)</td>
                </tr>
                <tr>
                    <td>จำนวนวัน</td>
                    <td><?= e((string)$daysInt) ?></td>
                </tr>
                <tr>
                    <td>ค่าลงทะเบียนทั้งหมด</td>
                    <td class="total-fee"><?= number_format($totalFee, 2) ?> บาท</td>
                </tr>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="credit-wrapper">
    <div class="credit-box">
        <div>ผู้พัฒนา: เตวิช แสนโบราณ</div>
        <div>รหัส: 68040233117</div>
    </div>
</div>

<script>
function pickRandom(arr) {
    return arr[Math.floor(Math.random() * arr.length)];
}

function shuffleArray(arr) {
    const copy = [...arr];
    for (let i = copy.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [copy[i], copy[j]] = [copy[j], copy[i]];
    }
    return copy;
}

function fillTestData() {
    document.getElementById('applicant_id').value = 'TR001';
    document.getElementById('full_name').value = 'เตวิช แสนโบราณ';
    document.getElementById('email').value = 'tevit@example.com';
    document.getElementById('course').value = 'Web Development';
    document.getElementById('days').value = '2';
}

function fillRandomInvalidData() {
    const fields = ['applicant_id', 'full_name', 'email', 'course', 'days'];

    // สุ่มจำนวนช่องที่จะให้ผิด (1 ถึง 4 ช่อง เพื่อไม่ให้ผิดครบทุกช่องเสมอไป)
    const invalidCount = Math.floor(Math.random() * 4) + 1;
    const invalidFields = new Set(shuffleArray(fields).slice(0, invalidCount));

    const validData = {
        applicant_id: 'TR' + String(Math.floor(Math.random() * 900) + 100),
        full_name: pickRandom(['เตวิช แสนโบราณ', 'สมชาย ใจดี', 'อนงค์ รักเรียน']),
        email: pickRandom(['tevit@example.com', 'student01@udru.ac.th', 'tester@mail.com']),
        course: pickRandom(['Web Development', 'Data Analytics', 'Artificial Intelligence', 'Cybersecurity']),
        days: String(Math.floor(Math.random() * 3) + 1)
    };

    const invalidData = {
        applicant_id: pickRandom(['tr001', 'TR12', 'TR1234', 'ABC001', 'TR-01', '']),
        full_name: pickRandom(['', 'เตวิช 123 @#', 'ทดสอบชื่อ$%^&*', 'ก'.repeat(105)]),
        email: pickRandom(['tevit', 'tevit@', '@example.com', 'tevit@@example..com', 'not an email', '']),
        course: pickRandom(['', 'Mobile App', 'Network Security', 'Unknown Course']),
        days: pickRandom(['0', '4', '-1', '1.5', 'abc', ''])
    };

    const finalApplicantId = invalidFields.has('applicant_id') ? invalidData.applicant_id : validData.applicant_id;
    const finalFullName    = invalidFields.has('full_name')    ? invalidData.full_name    : validData.full_name;
    const finalEmail       = invalidFields.has('email')       ? invalidData.email       : validData.email;
    const finalCourse      = invalidFields.has('course')      ? invalidData.course      : validData.course;
    const finalDays        = invalidFields.has('days')        ? invalidData.days        : validData.days;

    document.getElementById('applicant_id').value = finalApplicantId;
    document.getElementById('full_name').value    = finalFullName;
    document.getElementById('email').value       = finalEmail;

    const courseSelect = document.getElementById('course');
    if (Array.from(courseSelect.options).some(opt => opt.value === finalCourse)) {
        courseSelect.value = finalCourse;
    } else {
        courseSelect.value = '';
    }

    document.getElementById('days').value = finalDays;
}
</script>
</body>
</html>