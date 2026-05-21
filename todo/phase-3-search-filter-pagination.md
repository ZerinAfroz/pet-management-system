# Phase 3: Search, Filter & Pagination

**Priority:** P1 - High
**Estimated Effort:** 1-2 days

---

## Step 3.1: Create Reusable Pagination Component

### 3.1.1: Create `includes/pagination.php`

```php
<?php
function getPagination($totalItems, $itemsPerPage, $currentPage, $baseUrl) {
    $totalPages = ceil($totalItems / $itemsPerPage);
    $startPage = max(1, $currentPage - 2);
    $endPage = min($totalPages, $currentPage + 2);
    
    $html = '<div class="pagination">';
    
    // Previous button
    if ($currentPage > 1) {
        $html .= '<a href="' . $baseUrl . '&page=' . ($currentPage - 1) . '" class="page-link">&laquo; Prev</a>';
    }
    
    // Page numbers
    for ($i = $startPage; $i <= $endPage; $i++) {
        $active = ($i === $currentPage) ? ' active' : '';
        $html .= '<a href="' . $baseUrl . '&page=' . $i . '" class="page-link' . $active . '">' . $i . '</a>';
    }
    
    // Next button
    if ($currentPage < $totalPages) {
        $html .= '<a href="' . $baseUrl . '&page=' . ($currentPage + 1) . '" class="page-link">Next &raquo;</a>';
    }
    
    $html .= '</div>';
    $html .= '<p class="pagination-info">Showing ' . (($currentPage - 1) * $itemsPerPage + 1) . '-' . min($currentPage * $itemsPerPage, $totalItems) . ' of ' . $totalItems . ' results</p>';
    
    return $html;
}
?>
```

### 3.1.2: Add Pagination CSS to `css/style.css`

```css
.pagination {
    display: flex;
    justify-content: center;
    gap: 5px;
    margin: 20px 0;
}

.page-link {
    padding: 8px 14px;
    border: 1px solid var(--border);
    border-radius: 4px;
    text-decoration: none;
    color: var(--primary);
    transition: all 0.2s;
}

.page-link:hover {
    background-color: var(--primary);
    color: var(--white);
}

.page-link.active {
    background-color: var(--primary);
    color: var(--white);
    border-color: var(--primary);
}

.pagination-info {
    text-align: center;
    color: var(--gray);
    font-size: 14px;
}
```

---

## Step 3.2: Implement Search & Filter for Pets

### 3.2.1: Modify `adoption/pets.php`

Add search bar and filter above the table:

```php
<div class="search-filter">
    <form method="GET" action="">
        <div class="search-row">
            <input type="text" name="search" placeholder="Search by name or breed..." value="<?php echo sanitize($_GET['search'] ?? ''); ?>">
            <select name="status">
                <option value="">All Status</option>
                <option value="available" <?php echo (($_GET['status'] ?? '') === 'available') ? 'selected' : ''; ?>>Available</option>
                <option value="adopted" <?php echo (($_GET['status'] ?? '') === 'adopted') ? 'selected' : ''; ?>>Adopted</option>
            </select>
            <button type="submit" class="btn btn-primary">Search</button>
            <a href="pets.php" class="btn btn-danger">Clear</a>
        </div>
    </form>
</div>
```

### 3.2.2: Build Dynamic Query

Replace the static query with:

```php
$itemsPerPage = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $itemsPerPage;

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');

$whereClauses = [];
$params = [];
$types = '';

if (!empty($search)) {
    $whereClauses[] = "(PetName LIKE ? OR Breed LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= 'ss';
}

if (!empty($status)) {
    $whereClauses[] = "Status = ?";
    $params[] = $status;
    $types .= 's';
}

$whereSQL = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

// Count total
$countQuery = "SELECT COUNT(*) as total FROM pet_information $whereSQL";
$countStmt = mysqli_prepare($DbConnect, $countQuery);
if (!empty($params)) {
    mysqli_stmt_bind_param($countStmt, $types, ...$params);
}
mysqli_stmt_execute($countStmt);
$countResult = mysqli_stmt_get_result($countStmt);
$totalItems = mysqli_fetch_assoc($countResult)['total'];
mysqli_stmt_close($countStmt);

// Fetch data
$dataQuery = "SELECT PetID, PetName, Age, Breed, Status FROM pet_information $whereSQL ORDER BY PetID LIMIT ? OFFSET ?";
$dataStmt = mysqli_prepare($DbConnect, $dataQuery);
$allParams = array_merge($params, [$itemsPerPage, $offset]);
$allTypes = $types . 'ii';
mysqli_stmt_bind_param($dataStmt, $allTypes, ...$allParams);
mysqli_stmt_execute($dataStmt);
$PetData = mysqli_stmt_get_result($dataStmt);

// Build pagination URL
$baseUrl = 'pets.php?' . http_build_query(array_filter(['search' => $search, 'status' => $status]));
```

### 3.2.3: Add Pagination Below Table

```php
<?php if ($totalItems > $itemsPerPage): ?>
    <?php echo getPagination($totalItems, $itemsPerPage, $page, $baseUrl); ?>
<?php endif; ?>
```

---

## Step 3.3: Implement Search for Appointments

### Modify `veterinary/appointments.php`

Search fields:
- Pet ID (text)
- Doctor ID (text)
- Date range (from/to date inputs)
- Reason (text)

Same pattern as Step 3.2:
1. Build WHERE clauses dynamically
2. Count total for pagination
3. Fetch paginated results
4. Render pagination

---

## Step 3.4: Implement Search for Doctors

### Modify `veterinary/doctors.php`

Search fields:
- Name (text)
- Specialization (dropdown - get distinct values from DB)

---

## Step 3.5: Implement Search for Medicines

### Modify `veterinary/medicines.php`

Search fields:
- Name (text)
- Price range (min/max number inputs)

---

## Step 3.6: Add Search CSS

Add to `css/style.css`:

```css
.search-filter {
    margin-bottom: 20px;
}

.search-row {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    align-items: center;
}

.search-row input[type="text"],
.search-row select {
    padding: 8px 12px;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    font-size: 14px;
    flex: 1;
    min-width: 150px;
}

.search-row input[type="date"] {
    padding: 8px 12px;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    font-size: 14px;
}
```

---

## Step 3.7: Preserve Search State in Pagination Links

When building pagination URLs, always include current search/filter params:

```php
$baseUrl = 'pets.php?' . http_build_query(array_filter([
    'search' => $_GET['search'] ?? '',
    'status' => $_GET['status'] ?? '',
]));
```

This ensures clicking "Page 2" keeps the search term active.

---

## Step 3.8: Add "Items Per Page" Selector

Add to search forms:

```php
<select name="per_page">
    <option value="10" <?php echo (($_GET['per_page'] ?? '10') === '10') ? 'selected' : ''; ?>>10 per page</option>
    <option value="25" <?php echo (($_GET['per_page'] ?? '10') === '25') ? 'selected' : ''; ?>>25 per page</option>
    <option value="50" <?php echo (($_GET['per_page'] ?? '10') === '50') ? 'selected' : ''; ?>>50 per page</option>
</select>
```

Use `$_GET['per_page']` instead of hardcoded `$itemsPerPage`.

---

## Testing Checklist

- [ ] Pet search by name works
- [ ] Pet search by breed works
- [ ] Pet filter by status works
- [ ] Combined search + filter works
- [ ] Pagination shows correct page numbers
- [ ] "Next" and "Prev" buttons work
- [ ] Pagination preserves search state
- [ ] "Clear" button resets all filters
- [ ] "Items per page" selector works
- [ ] Appointment search by date range works
- [ ] Doctor search by specialization works
- [ ] Medicine search by price range works
- [ ] Empty search results show friendly message
- [ ] Pagination info shows correct "Showing X-Y of Z"
