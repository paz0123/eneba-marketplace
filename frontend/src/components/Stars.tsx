export default function Stars({ value }: { value: number }) {
  return (
    <span className="stars" title={`${value.toFixed(1)} / 5`}>
      <span className="star">★</span> {value.toFixed(1)}
    </span>
  );
}
