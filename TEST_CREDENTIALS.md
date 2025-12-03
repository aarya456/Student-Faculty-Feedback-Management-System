# Test Credentials for Login

## How to Set Up Test Accounts

Run the SQL script in your database:
```bash
mysql -u root -p feedback_system < sql/test_credentials.sql
```

Or manually execute the SQL commands in `sql/test_credentials.sql`

## Login Credentials

### Faculty Accounts

#### Faculty 1 (Divisions A & B)
- **Role**: Select "Faculty" in login page
- **Username**: `faculty1`
- **Password**: `password123`
- **Email**: john.smith@isquareit.edu.in
- **Division**: A and B (teaches both divisions)
- **Dashboard**: Will show anonymous student feedback for assigned courses

#### Faculty 2 (Division B)
- **Role**: Select "Faculty" in login page
- **Username**: `faculty2`
- **Password**: `password123`
- **Email**: sarah.williams@isquareit.edu.in
- **Division**: B
- **Dashboard**: Will show anonymous student feedback for assigned courses

#### Faculty 3 (Division A only)
- **Role**: Select "Faculty" in login page
- **Username**: `faculty3`
- **Password**: `password123`
- **Email**: michael.brown@isquareit.edu.in
- **Division**: A (only - NOT assigned to Division B)
- **Dashboard**: Will show anonymous student feedback for assigned courses

### Student Accounts

#### Student 1
- **Role**: Select "Student" in login page
- **Username**: `student1`
- **Password**: `password123`
- **Email**: alice.johnson@isquareit.edu.in
- **Roll Number**: STU001
- **Division**: A
- **Dashboard**: Will allow giving feedback to faculty in their division

#### Student 2 (Division A)
- **Role**: Select "Student" in login page
- **Username**: `student2`
- **Password**: `password123`
- **Email**: bob.davis@isquareit.edu.in
- **Roll Number**: STU002
- **Division**: A
- **Dashboard**: Can only see and give feedback to Division A faculty (faculty1), not Division B faculty (faculty2)

## What You Need to Do First

1. **Make sure divisions exist** (should already exist from database.sql):
   - Division A, B, C

2. **Make sure courses exist**:
   - The script creates "Database Management Systems" (DBMS101) if it doesn't exist

3. **Faculty-Student Assignment**:
   - Faculty 1 (faculty1 - John Smith) is assigned to both Division A and Division B
   - Faculty 2 (faculty2 - Sarah Williams) is assigned to Division B
   - Faculty 3 (faculty3 - Michael Brown) is assigned ONLY to Division A (not Division B)
   - Student 1 and Student 2 are both in Division A
   - **Student 1** can see and give feedback to both **Faculty 1 (John Smith)** and **Faculty 3 (Michael Brown)**
   - **Student 2** can see and give feedback only to **Faculty 3 (Michael Brown)**
   - This demonstrates custom filtering per student

## Testing the Flow

1. **As Faculty**:
   - Login with faculty1/password123
   - You'll see the faculty dashboard
   - Initially no feedback (empty)
   - After students submit feedback, you'll see anonymous ratings and comments

2. **As Student**:
   - **Login as student1/password123**:
     - You'll see the feedback form
     - Dropdown will show both **Dr. John Smith** (faculty1) and **Dr. Michael Brown** (faculty3)
   - **Login as student2/password123**:
     - You'll see the feedback form
     - Dropdown will show only **Dr. Michael Brown** (faculty3)
   - Rate each question 1-5 stars
   - Submit feedback
   - Faculty will see this feedback anonymously

## Alternative: Create Accounts via Admin Dashboard

If you prefer to create accounts through the admin interface:

1. **For Faculty**:
   - Login as admin
   - Go to "Faculty Management"
   - Add faculty: Name="Dr. John Smith", Email="john.smith@isquareit.edu.in"
   - Assign to Division A and a course
   - Then the faculty needs to register themselves with username/password

2. **For Student**:
   - Login as admin
   - Go to "Student Management"
   - Add student: Name="Alice Johnson", Email="alice.johnson@isquareit.edu.in", Roll No="STU001", Division=A
   - Or add student: Name="Bob Davis", Email="bob.davis@isquareit.edu.in", Roll No="STU002", Division=A
   - Then the student needs to register themselves with username/password

**Note**: The SQL script above creates accounts WITH credentials pre-set, so you can login immediately without registration.

## Testing Student-Specific Faculty Filtering

To verify the custom filtering per student:
1. **Login as `student1`** (Division A):
   - On the feedback form, you should see both:
     - **Dr. John Smith** (faculty1 - teaches both A and B divisions)
     - **Dr. Michael Brown** (faculty3 - teaches only A division)

2. **Login as `student2`** (Division A):
   - On the feedback form, you should see only:
     - **Dr. Michael Brown** (faculty3 - teaches only A division)
   - You should NOT see **Dr. John Smith** (faculty1) even though he teaches Division A

This demonstrates custom filtering where different students in the same division can see different faculty members.

