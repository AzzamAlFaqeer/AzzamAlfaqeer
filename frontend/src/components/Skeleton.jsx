import './Skeleton.css';

const Skeleton = ({ variant = 'rect', width = '100%', height = '1rem', count = 1, className = '' }) => {
  const items = Array.from({ length: count });

  return (
    <div className={`skeleton-wrapper ${className}`}>
      {items.map((_, index) => (
        <div
          key={index}
          className={`skeleton skeleton-${variant}`}
          style={{
            width: typeof width === 'number' ? `${width}px` : width,
            height: typeof height === 'number' ? `${height}px` : height,
          }}
        />
      ))}
    </div>
  );
};

export default Skeleton;
