import { useState } from 'react';
import SearchBar from './SearchBar';
import './DataTable.css';

export default function DataTable({
  columns,
  data,
  loading = false,
  emptyMessage = 'لا توجد بيانات',
  actions,
  onRowClick,
  rowKey = 'id',
  searchPlaceholder,
}) {
  const [sortKey, setSortKey] = useState(null);
  const [sortDir, setSortDir] = useState('asc');
  const [search, setSearch] = useState('');

  const handleSort = (key) => {
    if (sortKey === key) {
      setSortDir(sortDir === 'asc' ? 'desc' : 'asc');
    } else {
      setSortKey(key);
      setSortDir('asc');
    }
  };

  const filteredData = search
    ? (data || []).filter((row) =>
        columns.some((col) => {
          const val = row[col.key];
          return val && String(val).toLowerCase().includes(search.toLowerCase());
        })
      )
    : data || [];

  const sortedData = [...filteredData].sort((a, b) => {
    if (!sortKey) return 0;
    const aVal = a[sortKey] ?? '';
    const bVal = b[sortKey] ?? '';
    const cmp = String(aVal).localeCompare(String(bVal), 'ar');
    return sortDir === 'asc' ? cmp : -cmp;
  });

  if (loading) {
    return (
      <div className="data-table-wrapper">
        <div className="table-loading">
          <i className="fas fa-spinner fa-spin"></i>
          <span>جاري التحميل...</span>
        </div>
      </div>
    );
  }

  if (!data || data.length === 0) {
    return (
      <div className="data-table-wrapper">
        {searchPlaceholder && <SearchBar value={search} onChange={setSearch} onSearch={() => {}} placeholder={searchPlaceholder} />}
        <div className="table-empty">
          <i className="fas fa-inbox"></i>
          <p>{emptyMessage}</p>
        </div>
      </div>
    );
  }

  return (
    <div className="data-table-wrapper">
      {searchPlaceholder && <SearchBar value={search} onChange={setSearch} onSearch={() => {}} placeholder={searchPlaceholder} />}
      <div className="table-responsive">
        <table className="data-table">
          <thead>
            <tr>
              {columns.map((col) => (
                <th
                  key={col.key || col.label}
                  className={col.sortable ? 'sortable' : ''}
                  onClick={() => col.sortable && handleSort(col.key)}
                  style={col.width ? { width: col.width } : {}}
                >
                  {col.label}
                  {col.sortable && sortKey === col.key && (
                    <i className={`fas fa-sort-${sortDir === 'asc' ? 'up' : 'down'}`}></i>
                  )}
                </th>
              ))}
              {actions && <th className="actions-col">الإجراءات</th>}
            </tr>
          </thead>
          <tbody>
            {sortedData.map((row, idx) => (
              <tr
                key={row[rowKey] || idx}
                className={onRowClick ? 'clickable' : ''}
                onClick={() => onRowClick && onRowClick(row)}
              >
                {columns.map((col) => (
                  <td key={col.key || col.label} className={col.className || ''}>
                    {col.render ? col.render(row[col.key], row, idx) : row[col.key]}
                  </td>
                ))}
                {actions && (
                  <td className="actions-cell">
                    <div className="actions-group">
                      {actions(row)}
                    </div>
                  </td>
                )}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
