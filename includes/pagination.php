<?php
function renderPagination($totalItems, $itemsPerPage, $currentPage, $baseUrl) {
    $totalPages = ceil($totalItems / $itemsPerPage);
    if ($totalPages <= 1) return '';
    
    $startPage = max(1, $currentPage - 2);
    $endPage = min($totalPages, $currentPage + 2);
    
    $html = '<div class="pagination">';
    
    if ($currentPage > 1) {
        $html .= '<a href="' . $baseUrl . '&page=' . ($currentPage - 1) . '" class="page-link">&laquo; Prev</a>';
    }
    
    for ($i = $startPage; $i <= $endPage; $i++) {
        $active = ($i === $currentPage) ? ' active' : '';
        $html .= '<a href="' . $baseUrl . '&page=' . $i . '" class="page-link' . $active . '">' . $i . '</a>';
    }
    
    if ($currentPage < $totalPages) {
        $html .= '<a href="' . $baseUrl . '&page=' . ($currentPage + 1) . '" class="page-link">Next &raquo;</a>';
    }
    
    $html .= '</div>';
    
    $showingStart = (($currentPage - 1) * $itemsPerPage) + 1;
    $showingEnd = min($currentPage * $itemsPerPage, $totalItems);
    $html .= '<p class="pagination-info">Showing ' . $showingStart . '-' . $showingEnd . ' of ' . $totalItems . ' results</p>';
    
    return $html;
}
?>
