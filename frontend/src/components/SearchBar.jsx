import './SearchBar.css';
import AppButton from './ui/AppButton';

export default function SearchBar({ value, onChange, onSearch, placeholder = 'بحث...', extra }) {
  const handleSubmit = (e) => {
    e.preventDefault();
    if (onSearch) onSearch(value);
  };

  return (
    <form className="search-bar" onSubmit={handleSubmit}>
      <div className="search-input-wrapper">
        <i className="fas fa-search search-icon"></i>
        <input
          type="text"
          className="search-input"
          value={value}
          onChange={(e) => onChange(e.target.value)}
          placeholder={placeholder}
        />
      </div>
      <AppButton type="submit" className="search-btn">بحث</AppButton>
      {extra}
    </form>
  );
}
